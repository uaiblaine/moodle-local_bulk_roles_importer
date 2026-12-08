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
 * Migration of stored Git settings.
 *
 * @package     local_bulk_roles_importer
 * @copyright   2026 Anderson Blaine
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_bulk_roles_importer\local;

/**
 * Brings stored Git settings to what the current settings expect; safe to run more than once.
 */
final class settings_migration {
    /** @var string The project older releases offered as a default, and saved at install. */
    public const PLACEHOLDER_PROJECT = 'moodle/template-01/roles';

    /**
     * Clear the placeholder repository and encrypt tokens stored in clear.
     *
     * Older releases saved the placeholder as each project setting at install, so a site that never set
     * a project would import from a repository someone else may own. Tokens were stored in clear before
     * the token settings encrypted them.
     *
     * @return void
     */
    public static function run(): void {
        foreach (['github', 'gitlab'] as $provider) {
            $project = get_config('local_bulk_roles_importer', $provider . 'project');
            if (is_string($project) && trim($project, " \t\n\r\0\x0B/") === self::PLACEHOLDER_PROJECT) {
                set_config($provider . 'project', '', 'local_bulk_roles_importer');
            }

            $token = get_config('local_bulk_roles_importer', $provider . 'token');
            if (is_string($token) && trim($token) !== '' && !str_starts_with($token, \core\encryption::METHOD_SODIUM . ':')) {
                set_config($provider . 'token', \core\encryption::encrypt(trim($token)), 'local_bulk_roles_importer');
            }
        }
    }
}
