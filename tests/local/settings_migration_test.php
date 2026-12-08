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
 * Tests for the migration of stored Git settings.
 *
 * @package     local_bulk_roles_importer
 * @copyright   2026 Anderson Blaine
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_bulk_roles_importer\local;

/**
 * The upgrade clears the placeholder repository and encrypts tokens stored in clear.
 *
 * @package     local_bulk_roles_importer
 * @copyright   2026 Anderson Blaine
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(settings_migration::class)]
final class settings_migration_test extends \advanced_testcase {
    /**
     * Placeholder repositories are cleared and clear tokens encrypted; anything else is kept.
     *
     * @return void
     */
    public function test_migration_clears_placeholder_and_encrypts_tokens(): void {
        $this->resetAfterTest();
        $encrypted = \core\encryption::encrypt('glpat_kept');
        set_config('githubproject', 'moodle/template-01/roles', 'local_bulk_roles_importer');
        set_config('gitlabproject', 'school/roles', 'local_bulk_roles_importer');
        set_config('githubtoken', 'ghp_clear', 'local_bulk_roles_importer');
        set_config('gitlabtoken', $encrypted, 'local_bulk_roles_importer');

        settings_migration::run();
        // Running it again changes nothing: a second upgrade step or a retried one is harmless.
        settings_migration::run();

        $config = get_config('local_bulk_roles_importer');
        $this->assertSame('', $config->githubproject);
        $this->assertSame('school/roles', $config->gitlabproject);
        $this->assertStringStartsWith('sodium:', $config->githubtoken);
        $this->assertSame('ghp_clear', \core\encryption::decrypt($config->githubtoken));
        $this->assertSame($encrypted, $config->gitlabtoken);
    }

    /**
     * Unset or empty settings stay as they are.
     *
     * @return void
     */
    public function test_migration_leaves_empty_settings(): void {
        $this->resetAfterTest();
        set_config('githubtoken', '', 'local_bulk_roles_importer');
        unset_config('gitlabtoken', 'local_bulk_roles_importer');

        settings_migration::run();

        $this->assertSame('', get_config('local_bulk_roles_importer', 'githubtoken'));
        $this->assertFalse(get_config('local_bulk_roles_importer', 'gitlabtoken'));
    }

    /**
     * The token settings are encrypted ones, and no project setting defaults to a repository.
     *
     * @return void
     */
    public function test_settings_store_tokens_encrypted_and_no_default_repository(): void {
        global $CFG;
        require_once($CFG->libdir . '/adminlib.php');
        $this->resetAfterTest();
        $this->setAdminUser();
        $root = admin_get_root(true, true);
        foreach (['github', 'gitlab'] as $provider) {
            $settings = admin_find_write_settings($root, ['s_local_bulk_roles_importer_' . $provider . 'token' => '']);
            $this->assertInstanceOf(\admin_setting_encryptedpassword::class, reset($settings), $provider);
            $settings = admin_find_write_settings($root, ['s_local_bulk_roles_importer_' . $provider . 'project' => '']);
            $this->assertSame('', reset($settings)->get_defaultsetting(), $provider);
        }
    }
}
