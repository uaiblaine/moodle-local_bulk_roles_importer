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
 * Tests for who may manage role imports.
 *
 * @package     local_bulk_roles_importer
 * @copyright   2026 Anderson Blaine
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_bulk_roles_importer\local;

/**
 * Who may manage role imports, and that every door asks it.
 *
 * @package     local_bulk_roles_importer
 * @copyright   2026 Anderson Blaine
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(access::class)]
final class access_test extends \advanced_testcase {
    /**
     * A user holding the given system capabilities.
     *
     * @param array $capabilities Capability names.
     * @return \stdClass User record.
     */
    private function user_with(array $capabilities): \stdClass {
        $system = \context_system::instance();
        $user = $this->getDataGenerator()->create_user();
        $roleid = create_role('Holder ' . $user->id, 'holder' . $user->id, '');
        foreach ($capabilities as $capability) {
            assign_capability($capability, CAP_ALLOW, $roleid, $system->id);
        }
        role_assign($roleid, $user->id, $system->id);
        return $user;
    }

    /**
     * Importing roles needs moodle/role:manage, as core's role editor does, besides moodle/site:config.
     *
     * @return void
     */
    public function test_managing_imports_needs_both_capabilities(): void {
        $this->resetAfterTest();

        foreach ([['moodle/site:config'], ['moodle/role:manage']] as $capabilities) {
            $this->setUser($this->user_with($capabilities));
            $this->assertFalse(access::can_manage(), implode(',', $capabilities));
            try {
                access::require_manage();
                $this->fail('Refused access was granted to ' . implode(',', $capabilities));
            } catch (\required_capability_exception $e) {
                $this->assertSame('nopermissions', $e->errorcode);
            }
        }

        // Control: both capabilities together are enough.
        $this->setUser($this->user_with(['moodle/site:config', 'moodle/role:manage']));
        $this->assertTrue(access::can_manage());
        access::require_manage();
    }

    /**
     * The upload page and the settings pages ask the same rule.
     *
     * @return void
     */
    public function test_every_door_asks_the_rule(): void {
        $root = dirname(__DIR__, 2) . '/';

        $page = file_get_contents($root . 'import_from_file.php');
        $this->assertMatchesRegularExpression('~\n\s*access::require_manage\(\);~', $page);
        $this->assertLessThan(strpos($page, 'admin_externalpage_setup('), strpos($page, 'access::require_manage()'));

        $settings = file_get_contents($root . 'settings.php');
        $this->assertMatchesRegularExpression('~if \(\$hassiteconfig && access::can_manage\(\)\) \{~', $settings);
    }
}
