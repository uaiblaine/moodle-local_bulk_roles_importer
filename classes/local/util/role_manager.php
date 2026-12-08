<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Utility class - role manager.
 *
 * File         role_manager.php
 * Encoding     UTF-8
 *
 * @package     local_bulk_roles_importer
 *
 * @copyright   Agiledrop, 2025
 * @author      Agiledrop ltd. <developer@agiledrop.com>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_bulk_roles_importer\local\util;

use coding_exception;
use context_system;
use core_role_preset;
use core_text;
use dml_exception;
use local_bulk_roles_importer\local\exception\transaction_rolled_back;
use moodle_exception;

/**
 * Utility class definition - role manager.
 */
class role_manager {
    /** @var int $lastimport Timestamp of last role importing. */
    private int $lastimport;

    /**
     * Constructor method.
     */
    public function __construct() {
        $this->set_lastimport();
    }

    /**
     * Set last role importing timestamp.
     *
     * @return void
     * @throws dml_exception
     */
    public function set_lastimport(): void {
        $lastimport = get_config('local_bulk_roles_importer', 'roleslastimport');
        if (!$lastimport) {
            $lastimport = -1;
            $this->mark_last_import_failed();
        }
        $this->lastimport = $lastimport;
    }

    /**
     * Get last role importing timestamp.
     *
     * @return int
     */
    public function get_lastimport(): int {
        return $this->lastimport;
    }

    /**
     * Check if role with given shortname exist.
     *
     * @param string $name Role shortname.
     * @return false|mixed Return role data object if exist otherwise false.
     */
    public function role_exist($name): mixed {
        return $this->get_role((string)$name);
    }

    /**
     * Update last role importing timestamp in config to mark a successful import.
     *
     * @return void
     */
    public function mark_last_import_success(): void {
        set_config('roleslastimport', time(), 'local_bulk_roles_importer');
    }

    /**
     * Update last role importing timestamp in config to mark a failed import.
     *
     * @return void
     */
    public function mark_last_import_failed(): void {
        set_config('roleslastimport', -1, 'local_bulk_roles_importer');
    }

    /**
     * Normalise a role shortname the same way Moodle parses a role preset.
     *
     * @param string $shortname Raw shortname.
     * @return string Normalised shortname (may be empty when nothing valid remains).
     */
    public static function normalise_shortname(string $shortname): string {
        return strtolower(clean_param($shortname, PARAM_ALPHANUMEXT));
    }

    /**
     * Parse a preset and validate its normalised shortname.
     *
     * @param string $xml Role definition xml.
     * @return array Parsed preset with the normalised shortname.
     * @throws moodle_exception When the preset or its shortname is invalid.
     */
    protected function parse_and_validate_preset(string $xml): array {
        $preset = core_role_preset::parse_preset($xml);
        if (!is_array($preset)) {
            throw new moodle_exception('error:invalid_xml', 'local_bulk_roles_importer');
        }

        $shortname = self::normalise_shortname((string)($preset['shortname'] ?? ''));
        if ($shortname === '' || core_text::strlen($shortname) > 100) {
            throw new moodle_exception(
                'error:invalid_shortname',
                'local_bulk_roles_importer',
                '',
                (string)($preset['shortname'] ?? '')
            );
        }
        $preset['shortname'] = $shortname;

        // Core's parser means to clean these three and to drop an unknown archetype, but its guards
        // test a variable it never sets, so they arrive raw; core's role form cleans them on save, and
        // this importer writes them without that form. An element the preset omits stays null.
        foreach (['name' => PARAM_TEXT, 'description' => PARAM_CLEANHTML] as $field => $type) {
            if (isset($preset[$field])) {
                $preset[$field] = clean_param((string)$preset[$field], $type);
            }
        }
        if (isset($preset['name'])) {
            // A role name is one line, as core's form field is; a line break would also forge lines in the import log.
            $preset['name'] = trim(preg_replace('~[\r\n\t\v\f ]+~', ' ', $preset['name']));
        }
        if (isset($preset['archetype']) && !array_key_exists((string)$preset['archetype'], get_role_archetypes())) {
            $preset['archetype'] = ($preset['archetype'] === '') ? '' : null;
        }

        return $preset;
    }

    /**
     * Refuse a preset whose role name another role already has, suggesting a free one.
     *
     * Mirrors the name check of core's role form (define_role_table_advanced::read_submitted_permissions()):
     * the same comparison, so the database's collation decides as it does there, and an empty name,
     * which shows the archetype's localised name, is never a duplicate. Runs before any write.
     *
     * @param array $preset Parsed preset; an omitted name keeps the role's own and is not checked.
     * @param int $roleid The role being updated, or 0 for a new one.
     * @return void
     * @throws moodle_exception error:duplicate_role_name
     */
    protected function require_free_role_name(array $preset, int $roleid): void {
        global $DB;

        $name = (string)($preset['name'] ?? '');
        if ($name === '') {
            return;
        }
        $other = $DB->get_record_select('role', 'name = ? AND id <> ?', [$name, $roleid], 'id, shortname', IGNORE_MULTIPLE);
        if (!$other) {
            return;
        }

        $base = $name . ' (' . $preset['shortname'] . ')';
        $suggestion = $base;
        for ($n = 2; $DB->record_exists_select('role', 'name = ? AND id <> ?', [$suggestion, $roleid]); $n++) {
            $suggestion = $base . ' ' . $n;
        }
        throw new moodle_exception('error:duplicate_role_name', 'local_bulk_roles_importer', '', (object)[
            'name' => $name,
            'other' => $other->shortname,
            'suggestion' => $suggestion,
        ]);
    }

    /**
     * Ensure the target role exists and matches the preset shortname.
     *
     * @param int $roleid Moodle role id.
     * @param string $shortname Normalised preset shortname.
     * @return void
     * @throws moodle_exception
     */
    protected function validate_target_role(int $roleid, string $shortname): void {
        global $DB;

        $current = $DB->get_field('role', 'shortname', ['id' => $roleid], MUST_EXIST);
        if ($current !== $shortname) {
            throw new moodle_exception('error:shortname_mismatch', 'local_bulk_roles_importer', '', $shortname);
        }
    }

    /**
     * Run the given callback inside a delegated transaction, rolling back on any failure.
     *
     * @param callable $callback Work to run.
     * @return void
     * @throws transaction_rolled_back When the work failed and the transaction was rolled back.
     * @throws \Throwable When the rollback itself failed.
     */
    protected function run_in_transaction(callable $callback): void {
        global $DB;

        $transaction = $DB->start_delegated_transaction();
        try {
            $callback();
            $transaction->allow_commit();
        } catch (\Throwable $e) {
            try {
                // Rolls back, then rethrows $e.
                $transaction->rollback($e);
            } catch (\Throwable $rethrown) {
                if ($rethrown !== $e) {
                    // The rollback itself failed, so do not report a rollback.
                    throw $rethrown;
                }
            }
            throw new transaction_rolled_back($e);
        }
    }

    /**
     * Create new moodle role from given xml preset.
     *
     * Role data, context levels and permissions are written directly from the parsed
     * preset in a single transaction, so a failure leaves no partial role behind and
     * nothing depends on role-editor request parameters. Allow lists are linked later
     * with update_role_allows_from_xml(), so they can reference roles created after
     * this one in the same batch.
     *
     * @param string $xml Role definition xml.
     * @param string|null $shortname The shortname the caller decided on (the importer checks it against
     *     the "Allowed roles" setting); the preset's own must be the same.
     * @return int New role id.
     * @throws moodle_exception
     */
    public function create_role_from_xml(string $xml, ?string $shortname = null): int {
        global $DB;

        $preset = $this->parse_and_validate_preset($xml);
        if ($shortname !== null && $preset['shortname'] !== $shortname) {
            throw new moodle_exception('error:shortname_mismatch', 'local_bulk_roles_importer', '', $shortname);
        }
        if ($DB->record_exists('role', ['shortname' => $preset['shortname']])) {
            throw new moodle_exception('error:shortname_exists', 'local_bulk_roles_importer', '', $preset['shortname']);
        }
        $this->require_free_role_name($preset, 0);

        $roleid = 0;
        $this->run_in_transaction(function () use ($preset, &$roleid): void {
            $roleid = (int)create_role(
                (string)($preset['name'] ?? ''),
                $preset['shortname'],
                (string)($preset['description'] ?? ''),
                (string)($preset['archetype'] ?? '')
            );
            $this->update_contextlevels($roleid, $preset['contextlevels'] ?? null);
            $this->update_permissions($roleid, $preset['permissions'] ?? []);
        });

        return $roleid;
    }

    /**
     * Resolve every allow-list target in a Git preset before any links are overwritten.
     *
     * @param string $xml A validated role preset.
     * @return array Target role IDs for each section present in the preset.
     * @throws moodle_exception When the preset does not parse or a referenced role does not exist.
     */
    public function resolve_allow_lists(string $xml): array {
        $preset = simplexml_load_string($xml, \SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        if ($preset === false) {
            throw new moodle_exception('error:invalid_xml', 'local_bulk_roles_importer');
        }
        $allowlists = [];
        foreach (['allowassign', 'allowoverride', 'allowswitch', 'allowview'] as $section) {
            if (!isset($preset->$section)) {
                continue;
            }
            $allowlists[$section] = [];
            foreach ($preset->$section->shortname as $target) {
                $shortname = (string)$target;
                $role = $this->get_role($shortname);
                if (!$role) {
                    throw new moodle_exception('error:missing_allow_target', 'local_bulk_roles_importer', '', (object)[
                        'section' => $section,
                        'shortname' => $shortname,
                    ]);
                }
                $allowlists[$section][] = (int)$role->id;
            }
        }
        return $allowlists;
    }

    /**
     * Update existing Moodle role with given xml preset.
     *
     * All changes run in one transaction. Name, description, archetype, context levels and allow
     * lists are only changed when their XML element is present, as core's role form applies a preset;
     * an empty element clears them. A capability the permissions section omits keeps its override
     * unless the "Capabilities the preset omits" setting says to reset it; a preset with no permissions
     * section changes no capability either way.
     *
     * @param int $roleid Moodle role id.
     * @param string $xml Role definition xml.
     * @param array|null $allowlists Resolved targets for Git imports, or null to use Moodle's preset parser.
     *
     * @return void
     * @throws moodle_exception
     */
    public function update_role_from_xml(int $roleid, string $xml, ?array $allowlists = null): void {
        $preset = ($allowlists ?? []) + $this->parse_and_validate_preset($xml);
        $this->validate_target_role($roleid, $preset['shortname']);
        $this->require_free_role_name($preset, $roleid);
        $resetomitted = self::resets_omitted_capabilities() && self::has_permissions_section($xml);

        $this->run_in_transaction(function () use ($roleid, $preset, $resetomitted): void {
            $this->update_role_info($roleid, $preset);
            $this->update_contextlevels($roleid, $preset['contextlevels'] ?? null);
            $this->apply_allows($roleid, $preset);
            $this->update_permissions($roleid, $preset['permissions'] ?? [], $resetomitted);
            $this->trigger_role_updated($roleid);
        });
    }

    /**
     * Update only the allow lists of an existing role from the given xml preset.
     *
     * Used for roles created earlier in the same import, so references to roles
     * created later in the batch can be resolved without rewriting the whole role.
     *
     * @param int $roleid Moodle role id.
     * @param string $xml Role definition xml.
     * @param array|null $allowlists Resolved targets for Git imports, or null to use Moodle's preset parser.
     * @return void
     * @throws moodle_exception
     */
    public function update_role_allows_from_xml(int $roleid, string $xml, ?array $allowlists = null): void {
        $preset = ($allowlists ?? []) + $this->parse_and_validate_preset($xml);
        $this->validate_target_role($roleid, $preset['shortname']);
        $this->require_free_role_name($preset, $roleid);

        $this->run_in_transaction(function () use ($roleid, $preset): void {
            $this->apply_allows($roleid, $preset);
        });
    }

    /**
     * Apply all allow lists present in the parsed preset.
     *
     * @param int $roleid Moodle role id.
     * @param array $preset Parsed preset.
     * @return void
     */
    protected function apply_allows(int $roleid, array $preset): void {
        foreach (['assign', 'override', 'switch', 'view'] as $allowtype) {
            $this->update_allows($allowtype, $roleid, $preset['allow' . $allowtype] ?? null);
        }
    }

    /**
     * Update the name, description and archetype a preset carries; an omitted element keeps its value.
     *
     * @param int $roleid Moodle role id.
     * @param array $preset Parsed and validated preset ({@see self::parse_and_validate_preset()}).
     * @return void
     * @throws dml_exception
     */
    protected function update_role_info(int $roleid, array $preset): void {
        global $DB;

        $record = ['id' => $roleid];
        foreach (['name', 'description', 'archetype'] as $field) {
            if (isset($preset[$field])) {
                $record[$field] = (string)$preset[$field];
            }
        }
        if (count($record) > 1) {
            $DB->update_record('role', (object)$record);
        }
    }

    /**
     * Trigger core's role_updated event with the role as it was saved, context levels included.
     *
     * @param int $roleid Moodle role id.
     * @return void
     * @throws coding_exception
     * @throws dml_exception
     */
    protected function trigger_role_updated(int $roleid): void {
        global $DB;

        $role = $DB->get_record('role', ['id' => $roleid], '*', MUST_EXIST);
        \core\event\role_updated::create([
            'objectid' => $roleid,
            'context' => \context_system::instance(),
            'other' => [
                'name' => $role->name,
                'shortname' => $role->shortname,
                'description' => $role->description,
                'archetype' => $role->archetype,
                'contextlevels' => get_role_contextlevels($roleid),
            ],
        ])->trigger();
    }

    /**
     * Update context levels assignments for selected role with given context levels.
     *
     * @param int $roleid Moodle role id.
     * @param array|null $contextlevels Context levels, or null to keep the current ones.
     *
     * @return void
     * @throws dml_exception
     */
    protected function update_contextlevels(int $roleid, ?array $contextlevels): void {
        global $DB;

        // Section omitted from the preset: keep current context levels.
        if ($contextlevels === null) {
            return;
        }

        // Get current context levels.
        $currentcontexts = get_role_contextlevels($roleid);

        foreach ($currentcontexts as $context) {
            // Check if current context is not in submitted context, delete them.
            if (!in_array((int)$context, $contextlevels)) {
                // Delete context.
                $conditions = [
                    'roleid' => $roleid,
                    'contextlevel' => (int)$context,
                ];
                $DB->delete_records('role_context_levels', $conditions);
            }
        }

        // Get trough submitted context.
        foreach ($contextlevels as $contextlevel) {
            $conditions = [
                'roleid' => $roleid,
                'contextlevel' => (int)$contextlevel,
            ];

            if ($DB->record_exists('role_context_levels', $conditions)) {
                continue;
            }

            $DB->insert_record('role_context_levels', $conditions);
        }
    }

    /**
     * Update moodle allows assignments for selected role.
     *
     * @param string $allowtype Type, ie: assign, override, switch and view.
     * @param int $roleid Moodle role id.
     * @param array|null $permissions Allowed role ids, or null to keep the current list.
     *
     * @return void
     * @throws dml_exception
     */
    protected function update_allows(string $allowtype, int $roleid, ?array $permissions): void {
        global $DB;

        // Section omitted from the preset: keep current allow list.
        if ($permissions === null) {
            return;
        }

        // The preset parser uses -1 for "this role"; resolve it to the role id.
        $resolved = [];
        foreach ($permissions as $permission) {
            $permission = (int)$permission;
            $resolved[] = ($permission === -1) ? $roleid : $permission;
        }
        $permissions = array_values(array_unique($resolved));

        $tablename = 'role_allow_' . $allowtype;
        $keyname = 'allow' . $allowtype;

        // Get current allows.
        $rows = $DB->get_records($tablename, ['roleid' => $roleid]);
        $currentallows = [];
        foreach ($rows as $row) {
            $currentallows[] = (int)$row->$keyname;
        }

        foreach ($currentallows as $currentallow) {
            // Check if current allow is not in submitted permissions, then remove it.
            if (!in_array($currentallow, $permissions)) {
                $conditions = [
                    'roleid' => $roleid,
                    $keyname => $currentallow,
                ];
                $DB->delete_records($tablename, $conditions);

                // Trigger event for removed role allowance.
                $eventclass = "\\core\\event\\role_allow_{$allowtype}_updated";
                $eventclass::create([
                        'context' => \context_system::instance(),
                        'objectid' => $roleid,
                        'other' => ['targetroleid' => $currentallow, 'allow' => false],
                ])->trigger();
            }
        }

        foreach ($permissions as $permission) {
            $conditions = [
                'roleid' => $roleid,
                $keyname => $permission,
            ];

            if ($DB->record_exists($tablename, $conditions)) {
                continue;
            }

            $DB->insert_record($tablename, $conditions);

            // Trigger event for added role allowance.
            $eventclass = "\\core\\event\\role_allow_{$allowtype}_updated";
            $eventclass::create([
                    'context' => \context_system::instance(),
                    'objectid' => $roleid,
                    'other' => ['targetroleid' => $permission, 'allow' => true],
            ])->trigger();
        }
    }

    /**
     * Whether the site resets the overrides of capabilities a preset omits.
     *
     * Only the stored value 'inherit' resets; an unset, empty or unknown value keeps the overrides,
     * the behaviour before the setting existed.
     *
     * @return bool
     */
    protected static function resets_omitted_capabilities(): bool {
        return get_config('local_bulk_roles_importer', 'omittedcapabilities') === 'inherit';
    }

    /**
     * Whether a preset has the permissions section core's parser reads.
     *
     * core_role_preset::parse_preset() returns an empty permissions array both for an empty section and
     * for none, so the section is looked up here the way that parser finds it (the node whose path is
     * exactly /role/permissions). A preset that cannot be read counts as having none, so nothing is reset.
     *
     * @param string $xml Role definition xml.
     * @return bool
     */
    protected static function has_permissions_section(string $xml): bool {
        $dom = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $loaded = $dom->loadXML($xml, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        if (!$loaded) {
            return false;
        }
        foreach ($dom->getElementsByTagName('permissions') as $node) {
            if ($node->getNodePath() === '/role/permissions') {
                return true;
            }
        }
        return false;
    }

    /**
     * Update permissions for selected role.
     *
     * @param int $roleid Moodle role id.
     * @param array $permissions Array of permissions.
     * @param bool $resetomitted Also remove the role's system-context overrides of capabilities
     *     $permissions does not name, as core's role editor does when it applies a preset.
     *
     * @return void
     * @throws coding_exception
     * @throws dml_exception
     */
    protected function update_permissions(int $roleid, array $permissions, bool $resetomitted = false): void {
        global $DB;

        // Get all defined capabilities in Moodle.
        $definedcapabilities = get_all_capabilities();

        $context = context_system::instance();

        // Current role capabilities.
        $conditions = [
            'roleid' => (int)$roleid,
            'contextid' => $context->id,
        ];
        $rolescaps = $DB->get_records_menu('role_capabilities', $conditions, '', 'capability,permission');

        foreach ($permissions as $capability => $submittedvalue) {
            // Skip capabilities that do not exist in this Moodle.
            if (!array_key_exists($capability, $definedcapabilities)) {
                continue;
            }

            $submittedvalue = (int)$submittedvalue;
            $rolehascap = array_key_exists($capability, $rolescaps);

            if ($submittedvalue === CAP_INHERIT) {
                // Explicit inherit: remove any existing system-context override.
                if ($rolehascap) {
                    unassign_capability($capability, $roleid, $context->id);
                }
                continue;
            }

            if (!$rolehascap || (int)$rolescaps[$capability] !== $submittedvalue) {
                assign_capability($capability, $submittedvalue, $roleid, $context, true);
            }
        }

        if ($resetomitted) {
            foreach (array_keys($rolescaps) as $capability) {
                // A row of a capability no longer defined is core's capabilities cleanup's to remove:
                // unassign_capability() throws for it, which would fail this role on every import.
                if (!array_key_exists($capability, $permissions) && array_key_exists($capability, $definedcapabilities)) {
                    unassign_capability($capability, $roleid, $context->id);
                }
            }
        }
    }

    /**
     * Get role for selected shortname.
     *
     * @param string $shortname Role shortname.
     * @return false|mixed
     */
    public function get_role(string $shortname): mixed {
        global $DB;

        $shortname = self::normalise_shortname($shortname);
        if ($shortname === '') {
            return false;
        }

        return $DB->get_record('role', ['shortname' => $shortname]);
    }
}
