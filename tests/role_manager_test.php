<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * PHPUnit tests for the role_manager class.
 *
 * File         role_manager_test.php
 * Encoding     UTF-8
 *
 * @package     local_bulk_roles_importer
 * @copyright   Agiledrop, 2025
 * @author      Agiledrop ltd. <developer@agiledrop.com>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_bulk_roles_importer;

use advanced_testcase;
use context_system;
use local_bulk_roles_importer\local\util\role_manager;
use moodle_exception;

/**
 * Unit tests for role_manager class.
 *
 * @package     local_bulk_roles_importer
 * @copyright   Agiledrop, 2025
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\local_bulk_roles_importer\local\util\role_manager::class)]
final class role_manager_test extends advanced_testcase {
    /**
     * Reset Moodle after each test.
     *
     * @return void
     */
    public function setUp(): void {
        parent::setUp();
        $this->resetAfterTest(true);
    }

    /**
     * Build a role preset XML. Sections passed as null are omitted.
     *
     * @param string $shortname Shortname.
     * @param array|null $contextlevels Context level names.
     * @param array|null $allowassign Shortnames allowed to assign.
     * @param array $permissions Map of capability => inherit|allow|prevent|prohibit.
     * @param string|null $name Role name; by default one of its own, as role names are unique.
     * @return string
     */
    private function preset(
        string $shortname,
        ?array $contextlevels = null,
        ?array $allowassign = null,
        array $permissions = [],
        ?string $name = null
    ): string {
        $xml = '<?xml version="1.0" encoding="UTF-8"?><role>';
        $xml .= '<shortname>' . s($shortname) . '</shortname>';
        $xml .= '<name>' . s($name ?? 'Test role ' . $shortname) . '</name><description></description><archetype></archetype>';
        if ($contextlevels !== null) {
            $xml .= '<contextlevels>';
            foreach ($contextlevels as $level) {
                $xml .= '<level>' . $level . '</level>';
            }
            $xml .= '</contextlevels>';
        }
        if ($allowassign !== null) {
            $xml .= '<allowassign>';
            foreach ($allowassign as $target) {
                $xml .= '<shortname>' . $target . '</shortname>';
            }
            $xml .= '</allowassign>';
        }
        $xml .= '<permissions>';
        foreach ($permissions as $capability => $permission) {
            $xml .= "<{$permission}>{$capability}</{$permission}>";
        }
        $xml .= '</permissions></role>';
        return $xml;
    }

    /**
     * New roles are created under the normalised shortname.
     *
     * @return void
     */
    public function test_create_role_normalises_shortname(): void {
        global $DB;

        (new role_manager())->create_role_from_xml($this->preset('NewRole', ['course']));

        $role = $DB->get_record('role', ['shortname' => 'newrole'], '*', MUST_EXIST);
        $this->assertEquals([CONTEXT_COURSE], array_values(get_role_contextlevels($role->id)));
    }

    /**
     * Creating a role from XML saves capabilities without submitted form fields.
     */
    public function test_create_role_saves_preset_permissions(): void {
        global $DB;

        $xml = $this->preset('newpermissions', null, null, [
            'moodle/course:view' => 'allow',
            'moodle/user:viewdetails' => 'prohibit',
        ]);
        (new role_manager())->create_role_from_xml($xml);

        $roleid = $DB->get_field('role', 'id', ['shortname' => 'newpermissions'], MUST_EXIST);
        $permissions = $DB->get_records_menu('role_capabilities', [
            'roleid' => $roleid,
            'contextid' => context_system::instance()->id,
        ], '', 'capability,permission');
        $this->assertEquals([
            'moodle/course:view' => CAP_ALLOW,
            'moodle/user:viewdetails' => CAP_PROHIBIT,
        ], $permissions);
    }

    /**
     * Creating a role ignores role-editor request parameters.
     *
     * @return void
     */
    public function test_create_role_ignores_request_parameters(): void {
        global $DB;

        $_POST['shortname'] = 'hijacked';
        $_POST['name'] = 'Hijacked';
        $_POST['moodle/course:view'] = (string)CAP_PROHIBIT;
        try {
            $roleid = (new role_manager())->create_role_from_xml(
                $this->preset('requestrole', ['course'], null, ['moodle/course:view' => 'allow'], 'Request role')
            );
        } finally {
            unset($_POST['shortname'], $_POST['name'], $_POST['moodle/course:view']);
        }

        $role = $DB->get_record('role', ['id' => $roleid], '*', MUST_EXIST);
        $this->assertEquals('requestrole', $role->shortname);
        $this->assertEquals('Request role', $role->name);
        $this->assertEquals(CAP_ALLOW, $DB->get_field('role_capabilities', 'permission', [
            'roleid' => $roleid,
            'contextid' => context_system::instance()->id,
            'capability' => 'moodle/course:view',
        ]));
    }

    /**
     * A role that lists itself in an allow list is linked to itself.
     *
     * @return void
     */
    public function test_allows_self_reference_is_linked(): void {
        global $DB;

        $manager = new role_manager();
        $xml = $this->preset('selfrole', ['course'], ['selfrole']);
        $roleid = $manager->create_role_from_xml($xml);
        $manager->update_role_allows_from_xml($roleid, $xml);

        $this->assertTrue($DB->record_exists('role_allow_assign', ['roleid' => $roleid, 'allowassign' => $roleid]));
    }

    /**
     * Invalid shortnames are rejected before anything is written.
     *
     * @return void
     */
    public function test_invalid_shortname_is_rejected(): void {
        global $DB;

        $count = $DB->count_records('role');
        try {
            (new role_manager())->create_role_from_xml($this->preset('!!!'));
            $this->fail('Expected exception');
        } catch (moodle_exception $e) {
            $this->assertSame('error:invalid_shortname', $e->errorcode);
        }
        $this->assertSame($count, $DB->count_records('role'));
    }

    /**
     * Updating a role whose shortname does not match the preset is rejected.
     *
     * @return void
     */
    public function test_update_rejects_shortname_mismatch(): void {
        $roleid = create_role('Other', 'otherrole', '');

        $this->expectException(moodle_exception::class);
        (new role_manager())->update_role_from_xml($roleid, $this->preset('somethingelse'));
    }

    /**
     * Explicit inherit entries remove existing overrides; other values change in place.
     *
     * @return void
     */
    public function test_update_permissions_inherit_removes_override(): void {
        global $DB;

        $context = context_system::instance();
        $roleid = create_role('Perm', 'permrole', '');
        assign_capability('moodle/course:view', CAP_ALLOW, $roleid, $context->id);
        assign_capability('moodle/user:viewdetails', CAP_ALLOW, $roleid, $context->id);

        (new role_manager())->update_role_from_xml($roleid, $this->preset('permrole', null, null, [
            'moodle/course:view' => 'inherit',
            'moodle/user:viewdetails' => 'prohibit',
        ]));

        $caps = $DB->get_records_menu(
            'role_capabilities',
            ['roleid' => $roleid, 'contextid' => $context->id],
            '',
            'capability,permission'
        );
        $this->assertArrayNotHasKey('moodle/course:view', $caps);
        $this->assertEquals(CAP_PROHIBIT, $caps['moodle/user:viewdetails']);
    }

    /**
     * Omitted context level and allow sections keep the current values.
     *
     * @return void
     */
    public function test_update_preserves_omitted_sections(): void {
        global $DB;

        $studentid = $DB->get_field('role', 'id', ['shortname' => 'student']);
        $roleid = create_role('Keep', 'keeprole', '');
        set_role_contextlevels($roleid, [CONTEXT_COURSE]);
        core_role_set_assign_allowed($roleid, $studentid);

        (new role_manager())->update_role_from_xml($roleid, $this->preset('keeprole', null, null, [], 'Renamed'));

        $this->assertEquals('Renamed', $DB->get_field('role', 'name', ['id' => $roleid]));
        $this->assertEquals([CONTEXT_COURSE], array_values(get_role_contextlevels($roleid)));
        $this->assertTrue($DB->record_exists('role_allow_assign', ['roleid' => $roleid, 'allowassign' => $studentid]));
    }

    /**
     * Explicitly empty context level and allow sections clear the current values.
     *
     * @return void
     */
    public function test_update_clears_empty_sections(): void {
        global $DB;

        $studentid = $DB->get_field('role', 'id', ['shortname' => 'student']);
        $roleid = create_role('Clear', 'clearrole', '');
        set_role_contextlevels($roleid, [CONTEXT_COURSE]);
        core_role_set_assign_allowed($roleid, $studentid);

        (new role_manager())->update_role_from_xml($roleid, $this->preset('clearrole', [], []));

        $this->assertEquals([], get_role_contextlevels($roleid));
        $this->assertFalse($DB->record_exists('role_allow_assign', ['roleid' => $roleid]));
    }

    /**
     * A failure part way through an update rolls back every change to the role.
     *
     * @return void
     */
    public function test_update_failure_rolls_back(): void {
        global $DB;

        $this->preventResetByRollback();
        $roleid = create_role('Original', 'atomicrole', '');
        set_role_contextlevels($roleid, [CONTEXT_COURSE]);

        $manager = new class extends role_manager {
            /**
             * Fail after role info and context levels were written.
             *
             * @param int $roleid
             * @param array $permissions
             * @param bool $resetomitted
             * @return void
             */
            protected function update_permissions(int $roleid, array $permissions, bool $resetomitted = false): void {
                throw new \coding_exception('boom');
            }
        };

        try {
            $manager->update_role_from_xml($roleid, $this->preset('atomicrole', ['system'], null, [], 'Changed'));
            $this->fail('Expected exception');
        } catch (\local_bulk_roles_importer\local\exception\transaction_rolled_back $e) {
            $this->assertInstanceOf(\coding_exception::class, $e->getPrevious());
            $this->assertStringContainsString('boom', $e->getMessage());
        }

        $this->assertEquals('Original', $DB->get_field('role', 'name', ['id' => $roleid]));
        $this->assertEquals([CONTEXT_COURSE], array_values(get_role_contextlevels($roleid)));
    }

    /**
     * Allow lists of a role created earlier in a batch can reference roles created later.
     *
     * @return void
     */
    public function test_update_allows_links_roles_created_later(): void {
        global $DB;

        $manager = new role_manager();
        $firstxml = $this->preset('firstrole', ['course'], ['secondrole'], [], 'First');
        $manager->create_role_from_xml($firstxml);
        $manager->create_role_from_xml($this->preset('secondrole', ['course']));

        $firstid = $DB->get_field('role', 'id', ['shortname' => 'firstrole']);
        $secondid = $DB->get_field('role', 'id', ['shortname' => 'secondrole']);
        $this->assertFalse($DB->record_exists('role_allow_assign', ['roleid' => $firstid]));

        $manager->update_role_allows_from_xml($firstid, $firstxml);

        $this->assertTrue($DB->record_exists('role_allow_assign', ['roleid' => $firstid, 'allowassign' => $secondid]));
    }

    /**
     * Build a preset from raw elements placed between shortname and permissions.
     *
     * @param string $shortname Shortname.
     * @param string $elements XML elements, already escaped.
     * @return string
     */
    private function raw_preset(string $shortname, string $elements): string {
        return '<?xml version="1.0" encoding="UTF-8"?><role><shortname>' . s($shortname) . '</shortname>'
            . $elements . '<permissions></permissions></role>';
    }

    /**
     * An update keeps the name, description and archetype a preset omits, as core's role form does.
     *
     * @return void
     */
    public function test_update_keeps_omitted_role_info(): void {
        global $DB;

        $roleid = create_role('Kept name', 'keepinfo', 'Kept description', 'student');
        $manager = new role_manager();

        $manager->update_role_from_xml($roleid, $this->raw_preset('keepinfo', ''));
        $role = $DB->get_record('role', ['id' => $roleid]);
        $this->assertSame('Kept name', $role->name);
        $this->assertSame('Kept description', $role->description);
        $this->assertSame('student', $role->archetype);

        // Control: the same update carrying the elements changes them, and empty ones clear them.
        $manager->update_role_from_xml($roleid, $this->raw_preset(
            'keepinfo',
            '<name>New name</name><description></description><archetype>teacher</archetype>'
        ));
        $role = $DB->get_record('role', ['id' => $roleid]);
        $this->assertSame('New name', $role->name);
        $this->assertSame('', $role->description);
        $this->assertSame('teacher', $role->archetype);
    }

    /**
     * Name and description are cleaned as core's role form cleans them, on create and on update.
     *
     * @return void
     */
    public function test_preset_text_is_cleaned(): void {
        global $DB;

        $elements = '<name>' . s('<b>Bold</b> name<script>alert(1)</script>') . '</name>'
            . '<description>' . s('<p onclick="alert(2)">Kept</p><script>alert(3)</script>') . '</description>';
        $manager = new role_manager();

        $roleid = $manager->create_role_from_xml($this->raw_preset('cleaned', $elements));
        $role = $DB->get_record('role', ['id' => $roleid]);
        $this->assertStringNotContainsString('<', $role->name);
        $this->assertStringContainsString('Bold name', $role->name);
        $this->assertStringContainsString('Kept', $role->description);
        $this->assertStringNotContainsString('script', $role->description);
        $this->assertStringNotContainsString('onclick', $role->description);

        $DB->set_field('role', 'name', 'Reset', ['id' => $roleid]);
        $manager->update_role_from_xml($roleid, $this->raw_preset('cleaned', $elements));
        $this->assertStringNotContainsString('<', $DB->get_field('role', 'name', ['id' => $roleid]));

        // Control: plain text is stored as given.
        $manager->update_role_from_xml($roleid, $this->raw_preset('cleaned', '<name>Plain &amp; simple</name>'));
        $this->assertSame('Plain & simple', $DB->get_field('role', 'name', ['id' => $roleid]));
    }

    /**
     * An archetype core does not know is ignored: a new role gets none, an existing one keeps its own.
     *
     * @return void
     */
    public function test_unknown_archetype_is_ignored(): void {
        global $DB;

        $this->assertArrayNotHasKey('bogus', get_role_archetypes());
        $manager = new role_manager();

        $newid = $manager->create_role_from_xml($this->raw_preset('newbogus', '<archetype>bogus</archetype>'));
        $this->assertSame('', $DB->get_field('role', 'archetype', ['id' => $newid]));

        $roleid = create_role('Archetyped', 'oldbogus', '', 'student');
        $manager->update_role_from_xml($roleid, $this->raw_preset('oldbogus', '<archetype>bogus</archetype>'));
        $this->assertSame('student', $DB->get_field('role', 'archetype', ['id' => $roleid]));

        // Control: a known archetype is applied.
        $manager->update_role_from_xml($roleid, $this->raw_preset('oldbogus', '<archetype>teacher</archetype>'));
        $this->assertSame('teacher', $DB->get_field('role', 'archetype', ['id' => $roleid]));
    }

    /**
     * The role_updated event describes the role as saved, context levels included.
     *
     * @return void
     */
    public function test_role_updated_event_describes_saved_role(): void {
        $roleid = create_role('Before', 'evented', '');
        set_role_contextlevels($roleid, [CONTEXT_COURSE]);

        $sink = $this->redirectEvents();
        (new role_manager())->update_role_from_xml($roleid, $this->preset('evented', ['system'], null, [], 'After'));
        $events = array_values(array_filter($sink->get_events(), fn($e) => $e instanceof \core\event\role_updated));
        $sink->close();

        $this->assertCount(1, $events);
        $this->assertSame('After', $events[0]->other['name']);
        $this->assertEquals([CONTEXT_SYSTEM], array_values($events[0]->other['contextlevels']));
    }

    /**
     * A preset whose name another role already has is refused, with a free name to use instead.
     *
     * Mirrors the name check of core's role form ({@see \core_role_define_role_table_advanced}).
     *
     * @return void
     */
    public function test_duplicate_role_name_is_refused_with_a_suggestion(): void {
        global $DB;

        create_role('Shared name', 'holder', '');
        $manager = new role_manager();
        $refused = function (callable $write, string $suggestion): void {
            try {
                $write();
                $this->fail('A duplicate role name was written.');
            } catch (moodle_exception $e) {
                $this->assertSame('error:duplicate_role_name', $e->errorcode);
                $this->assertSame('holder', $e->a->other);
                $this->assertSame($suggestion, $e->a->suggestion);
                $this->assertStringContainsString($suggestion, $e->getMessage());
            }
        };

        // On create: nothing is written.
        $create = fn() => $manager->create_role_from_xml($this->preset('newcomer', null, null, [], 'Shared name'));
        $refused($create, 'Shared name (newcomer)');
        $this->assertFalse($DB->record_exists('role', ['shortname' => 'newcomer']));

        // The suggestion is itself free.
        create_role('Shared name (newcomer)', 'squatter', '');
        $refused($create, 'Shared name (newcomer) 2');

        // On update: the role keeps its name.
        $roleid = create_role('Own name', 'renamed', '');
        $update = fn() => $manager->update_role_from_xml($roleid, $this->preset('renamed', null, null, [], 'Shared name'));
        $refused($update, 'Shared name (renamed)');
        $this->assertSame('Own name', $DB->get_field('role', 'name', ['id' => $roleid]));

        // Control: a role keeps or takes a name nobody else has.
        $manager->update_role_from_xml($roleid, $this->preset('renamed', null, null, [], 'Own name'));
        $manager->update_role_from_xml($roleid, $this->preset('renamed', null, null, [], 'Fresh name'));
        $this->assertSame('Fresh name', $DB->get_field('role', 'name', ['id' => $roleid]));
        $manager->create_role_from_xml($this->preset('newcomer', null, null, [], 'Another name'));
        $this->assertTrue($DB->record_exists('role', ['shortname' => 'newcomer']));
    }

    /**
     * A new role is created only under the shortname its caller decided on, the one the allowlist checked.
     *
     * @return void
     */
    public function test_create_refuses_a_shortname_other_than_the_decided_one(): void {
        global $DB;

        $manager = new role_manager();
        try {
            $manager->create_role_from_xml($this->preset('realname'), 'checkedname');
            $this->fail('A role was created under a shortname nobody checked.');
        } catch (moodle_exception $e) {
            $this->assertSame('error:shortname_mismatch', $e->errorcode);
        }
        $this->assertFalse($DB->record_exists('role', ['shortname' => 'realname']));

        // Control: the decided shortname is created.
        $manager->create_role_from_xml($this->preset('realname'), 'realname');
        $this->assertTrue($DB->record_exists('role', ['shortname' => 'realname']));
    }

    /**
     * A role name is kept on one line, so it cannot forge lines in the import log.
     *
     * @return void
     */
    public function test_role_name_is_one_line(): void {
        global $DB;

        $roleid = (new role_manager())->create_role_from_xml(
            $this->preset('oneline', null, null, [], "  Reviewer\n   - manager [created]\r\n")
        );
        $this->assertSame('Reviewer - manager [created]', $DB->get_field('role', 'name', ['id' => $roleid]));
    }

    /**
     * A preset that is not well-formed XML resolves no allow list.
     *
     * @return void
     */
    public function test_allow_lists_of_an_unreadable_preset_are_refused(): void {
        try {
            (new role_manager())->resolve_allow_lists('<role><allowassign>');
            $this->fail('An unreadable preset resolved');
        } catch (\moodle_exception $e) {
            $this->assertSame('error:invalid_xml', $e->errorcode);
        }
    }

    /**
     * With "Reset to inherit", an update removes every system override the preset does not name,
     * as core's role editor does when it applies a preset.
     *
     * @return void
     */
    public function test_omitted_capabilities_are_reset_when_configured(): void {
        global $DB;

        $context = \context_system::instance();
        $update = function (string $mode, ?array $permissions) use ($context): int {
            $shortname = 'reset' . strtolower(random_string(8));
            $roleid = create_role('Role ' . $shortname, $shortname, '');
            assign_capability('moodle/site:viewreports', CAP_ALLOW, $roleid, $context);
            assign_capability('moodle/course:view', CAP_PROHIBIT, $roleid, $context);
            set_config('omittedcapabilities', $mode, 'local_bulk_roles_importer');
            $xml = $permissions === null
                ? '<?xml version="1.0" encoding="UTF-8"?><role><shortname>' . $shortname . '</shortname></role>'
                : $this->preset($shortname, null, null, $permissions, 'Role ' . $shortname);
            (new role_manager())->update_role_from_xml($roleid, $xml);
            return $roleid;
        };
        $caps = fn(int $roleid): array => $DB->get_records_menu(
            'role_capabilities',
            ['roleid' => $roleid, 'contextid' => $context->id],
            'capability',
            'capability, permission'
        );

        // Inherit: only what the preset names stays.
        $roleid = $update('inherit', ['moodle/site:viewreports' => 'allow']);
        $this->assertSame(['moodle/site:viewreports' => (string)CAP_ALLOW], $caps($roleid));

        // Inherit, with an override left behind by a capability no longer defined: the update still
        // succeeds and leaves that row to core's capabilities cleanup.
        $shortname = 'orphan' . strtolower(random_string(8));
        $roleid = create_role('Role ' . $shortname, $shortname, '');
        assign_capability('moodle/site:viewreports', CAP_ALLOW, $roleid, $context);
        $DB->insert_record('role_capabilities', (object)[
            'contextid' => $context->id,
            'roleid' => $roleid,
            'capability' => 'local/bulkrolesgone:view',
            'permission' => CAP_ALLOW,
            'timemodified' => time(),
            'modifierid' => 0,
        ]);
        set_config('omittedcapabilities', 'inherit', 'local_bulk_roles_importer');
        (new role_manager())->update_role_from_xml($roleid, $this->preset($shortname, null, null, [], 'Role ' . $shortname));
        $this->assertSame(['local/bulkrolesgone:view' => (string)CAP_ALLOW], $caps($roleid));

        // Inherit, but the preset has no permissions section: nothing is removed.
        $roleid = $update('inherit', null);
        $this->assertCount(2, $caps($roleid));

        // Control: keep (the default) leaves the omitted override in place.
        $roleid = $update('keep', ['moodle/site:viewreports' => 'allow']);
        $this->assertCount(2, $caps($roleid));
        unset_config('omittedcapabilities', 'local_bulk_roles_importer');
        $roleid = $update('', ['moodle/site:viewreports' => 'allow']);
        $this->assertCount(2, $caps($roleid));
    }
}
