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

namespace local_bulk_roles_importer\local;

use context_system;

/**
 * Who may manage role imports: the upload page and the settings that choose what the task imports.
 *
 * An import defines roles, so it asks moodle/role:manage as core's role editor
 * (admin/roles/define.php) does, besides moodle/site:config, which the admin pages ask.
 *
 * @package     local_bulk_roles_importer
 * @copyright   2026 Anderson Blaine
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class access {
    /** @var array Capabilities a user needs, all of them, in the system context. */
    private const CAPABILITIES = ['moodle/site:config', 'moodle/role:manage'];

    /**
     * Whether the current user may manage role imports.
     *
     * @return bool
     */
    public static function can_manage(): bool {
        return has_all_capabilities(self::CAPABILITIES, context_system::instance());
    }

    /**
     * Stop unless the current user may manage role imports.
     *
     * @return void
     * @throws \required_capability_exception
     */
    public static function require_manage(): void {
        foreach (self::CAPABILITIES as $capability) {
            require_capability($capability, context_system::instance());
        }
    }
}
