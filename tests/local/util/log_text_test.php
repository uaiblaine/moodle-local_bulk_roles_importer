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
 * Tests for the log line cleaner.
 *
 * @package     local_bulk_roles_importer
 * @copyright   2026 Anderson Blaine
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_bulk_roles_importer\local\util;

/**
 * Text written to the import log stays on one line and in its order.
 *
 * @package     local_bulk_roles_importer
 * @copyright   2026 Anderson Blaine
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(log_text::class)]
final class log_text_test extends \advanced_testcase {
    /**
     * Breaking characters of each kind, and invalid UTF-8.
     *
     * @return array
     */
    public static function breaking_provider(): array {
        return [
            'C0 line feed' => ["a\nb", 'a b'],
            'carriage return and escape' => ["a\r\x1b[2Kb", 'a [2Kb'],
            'DEL' => ["a\x7Fb", 'a b'],
            'C1 next line' => ["a\u{85}b", 'a b'],
            'C1 control sequence introducer' => ["a\u{9B}2Kb", 'a 2Kb'],
            'line separator' => ["a\u{2028}b", 'a b'],
            'paragraph separator' => ["a\u{2029}b", 'a b'],
            'right-to-left override' => ["a\u{202E}b", 'a b'],
            'right-to-left isolate' => ["a\u{2067}b\u{2069}", 'a b '],
            'right-to-left mark' => ["a\u{200F}b", 'a b'],
            'Arabic letter mark' => ["a\u{061C}b", 'a b'],
            'a run is one space' => ["a\r\n\u{2028}b", 'a b'],
            'invalid UTF-8' => ["a\xC3\x28b", 'a(b'],
        ];
    }

    /**
     * Every breaking character becomes a space and invalid bytes are dropped.
     *
     * @param string $text Text with breaking characters.
     * @param string $expected The one line.
     * @return void
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('breaking_provider')]
    public function test_breaking_characters_are_removed(string $text, string $expected): void {
        $this->assertSame($expected, log_text::one_line($text));
    }

    /**
     * Control: text in any script, with marks and emoji, is kept as written.
     *
     * @return void
     */
    public function test_ordinary_text_is_kept(): void {
        foreach (['Função de coordenação', 'مدير', 'учитель', 'role 👩‍🏫 é', 'plain'] as $text) {
            $this->assertSame($text, log_text::one_line($text));
        }
    }
}
