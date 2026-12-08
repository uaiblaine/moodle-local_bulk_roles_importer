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
 * Text written to the import log.
 *
 * @package     local_bulk_roles_importer
 * @copyright   2026 Anderson Blaine
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_bulk_roles_importer\local\util;

/**
 * Makes text from presets, file names and Git servers safe to write as one log line.
 */
final class log_text {
    /**
     * Characters that end a line or change how the rest of it is shown: C0 and C1 controls, DEL, the
     * Unicode line and paragraph separators and the bidirectional controls.
     */
    private const BREAKING = '/[\p{Cc}\x{2028}\x{2029}\x{061C}\x{200E}\x{200F}\x{202A}-\x{202E}\x{2066}-\x{2069}]+/u';

    /**
     * One line of text: every run of breaking characters becomes a space and invalid UTF-8 is dropped.
     *
     * A task log is read in a terminal and a web log in the browser; neither may be given a line the text
     * did not have, an escape sequence, or a reordering of what follows.
     *
     * @param string $text Text from outside the plugin.
     * @return string
     */
    public static function one_line(string $text): string {
        $text = (string)fix_utf8($text);
        $line = preg_replace(self::BREAKING, ' ', $text);
        if ($line === null) {
            // Unreachable after fix_utf8(); the byte class still keeps the line whole if PCRE refuses.
            $line = (string)preg_replace('/[\x00-\x1F\x7F-\xFF]+/', ' ', $text);
        }
        return $line;
    }
}
