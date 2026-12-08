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
 * PHPUnit tests for the file roles importer strategy.
 *
 * @package     local_bulk_roles_importer
 * @copyright   Agiledrop, 2025
 * @author      Agiledrop ltd. <developer@agiledrop.com>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_bulk_roles_importer;

use advanced_testcase;
use coding_exception;
use local_bulk_roles_importer\local\util\file_roles_importer_strategy;
use local_bulk_roles_importer\local\util\roles_importer_strategies_manager;
use moodle_exception;
use ZipArchive;

/**
 * Unit tests for the file roles importer strategy.
 *
 * @copyright   Agiledrop, 2025
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\local_bulk_roles_importer\local\util\file_roles_importer_strategy::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_bulk_roles_importer\local\util\roles_importer_strategies_manager::class)]
final class file_roles_importer_strategy_test extends advanced_testcase {
    /**
     * Build a role XML document.
     *
     * @param string $shortname
     * @return string
     */
    private function role_xml(string $shortname): string {
        return '<?xml version="1.0" encoding="UTF-8"?><role><shortname>' . $shortname . '</shortname></role>';
    }

    /**
     * Write content to an upload file in a new request directory.
     *
     * @param string $content
     * @return string Path of the upload file.
     */
    private function make_upload(string $content): string {
        $path = make_request_directory() . DIRECTORY_SEPARATOR . 'import_roles_file';
        file_put_contents($path, $content);
        return $path;
    }

    /**
     * A single XML upload returns one role that falls back to the uploaded file name.
     */
    public function test_single_xml_file(): void {
        $path = $this->make_upload($this->role_xml('single'));

        $roles = (new file_roles_importer_strategy($path))->get_roles();

        $this->assertCount(1, $roles);
        $this->assertSame('single', $roles[0]->shortname);
        $this->assertNull($roles[0]->filename);
        $this->assertTrue(is_file($path), 'The caller owns the upload and removes it.');
    }

    /**
     * A ZIP upload returns roles from nested XML files only, named by the file inside the ZIP.
     */
    public function test_zip_file_with_nested_xml(): void {
        $path = make_request_directory() . DIRECTORY_SEPARATOR . 'import_roles_file';
        $zip = new ZipArchive();
        $this->assertTrue($zip->open($path, ZipArchive::CREATE));
        $zip->addFromString('first.xml', $this->role_xml('first'));
        $zip->addFromString('nested/second.xml', $this->role_xml('second'));
        $zip->addFromString('readme.txt', 'not a role');
        $zip->close();

        $roles = (new file_roles_importer_strategy($path))->get_roles();

        $shortnames = array_column(array_map(fn($role) => (array)$role, $roles), 'shortname', 'filename');
        ksort($shortnames);
        $this->assertSame(['first.xml' => 'first', 'second.xml' => 'second'], $shortnames);
    }

    /**
     * A file that is neither XML nor ZIP is rejected with a language string ID.
     */
    public function test_invalid_file_format(): void {
        $path = $this->make_upload('this is not xml');

        try {
            (new file_roles_importer_strategy($path))->get_roles();
            $this->fail('Expected exception was not thrown.');
        } catch (moodle_exception $e) {
            $this->assertSame('error:invalid_file_format', $e->errorcode);
            $this->assertSame('local_bulk_roles_importer', $e->module);
        }
    }

    /**
     * A missing upload is rejected before importing.
     */
    public function test_unreadable_upload(): void {
        $path = make_request_directory() . DIRECTORY_SEPARATOR . 'missing';

        try {
            (new file_roles_importer_strategy($path))->get_roles();
            $this->fail('Expected exception was not thrown.');
        } catch (moodle_exception $e) {
            $this->assertSame('error:cannot_read_upload', $e->errorcode);
        }
    }

    /**
     * Uploads staged in different request directories do not affect each other.
     */
    public function test_request_directories_are_isolated(): void {
        $first = $this->make_upload($this->role_xml('first'));
        $second = $this->make_upload($this->role_xml('second'));
        $this->assertNotSame(dirname($first), dirname($second));

        $firstroles = (new file_roles_importer_strategy($first))->get_roles();
        $secondroles = (new file_roles_importer_strategy($second))->get_roles();

        $this->assertSame('first', $firstroles[0]->shortname);
        $this->assertSame('second', $secondroles[0]->shortname);
        $this->assertTrue(is_file($first));
        $this->assertTrue(is_file($second));
    }

    /**
     * The strategy needs an upload path.
     */
    public function test_requires_file_path(): void {
        $this->expectException(coding_exception::class);
        new file_roles_importer_strategy();
    }

    /**
     * The roles importer passes the upload path to the file strategy and imports from it.
     */
    public function test_roles_importer_uses_upload_path(): void {
        $this->resetAfterTest();
        $path = $this->make_upload($this->role_xml('fromupload'));

        $importer = new roles_importer('web');
        $importer->set_import_filename('upload.xml');
        $importer->set_import_filepath($path);

        ob_start();
        $importer->import_roles('file');
        $output = ob_get_clean();

        $this->assertStringContainsString('fromupload [created]', $output);
        $this->assertStringContainsString('failed: 0', $output);
        $this->assertTrue((bool)array_filter(get_all_roles(), fn($role) => $role->shortname === 'fromupload'));
    }

    /**
     * Provider labels are resolved from language strings.
     */
    public function test_provider_labels_use_language_strings(): void {
        $this->assertSame(
            [
                'github' => get_string('provider:github', 'local_bulk_roles_importer'),
                'gitlab' => get_string('provider:gitlab', 'local_bulk_roles_importer'),
            ],
            roles_importer_strategies_manager::get_automatic_strategies_names()
        );
        $this->assertSame(
            get_string('provider:file', 'local_bulk_roles_importer'),
            roles_importer_strategies_manager::get_strategies_names()['file']
        );
    }

    /**
     * Build a ZIP upload from a map of entry name => content.
     *
     * @param array $entries Entry name => content.
     * @return string Upload path.
     */
    private function make_zip(array $entries): string {
        $path = make_request_directory() . DIRECTORY_SEPARATOR . 'import_roles_file';
        $zip = new ZipArchive();
        $this->assertTrue($zip->open($path, ZipArchive::CREATE));
        foreach ($entries as $name => $content) {
            $zip->addFromString($name, $content);
        }
        $zip->close();
        return $path;
    }

    /**
     * Rewrite the unpacked size the first entry of a ZIP declares, in its local and central headers.
     *
     * @param string $path ZIP file.
     * @param int $size Size to declare.
     * @return void
     */
    private function declare_first_entry_size(string $path, int $size): void {
        $bytes = file_get_contents($path);
        $this->assertSame(0, strpos($bytes, "PK\x03\x04"));
        $central = strpos($bytes, "PK\x01\x02");
        $this->assertNotFalse($central);
        $bytes = substr_replace($bytes, pack('V', $size), 22, 4);
        $bytes = substr_replace($bytes, pack('V', $size), $central + 24, 4);
        file_put_contents($path, $bytes);

        $zip = new ZipArchive();
        $this->assertTrue($zip->open($path));
        $this->assertSame($size, $zip->statIndex(0)['size']);
        $zip->close();
    }

    /**
     * An archive over its entry or size limit is refused through the importer, before any role is written.
     *
     * The limits are lowered by a subclass so each case sits one step over a bound, beside a control
     * one step inside it. The size limit holds against the bytes an entry unpacks to, not the size its
     * header declares.
     *
     * @return void
     */
    public function test_archive_over_limits_is_refused_before_extraction(): void {
        global $DB;
        $this->resetAfterTest();

        $limited = get_class(new class ('unused') extends file_roles_importer_strategy {
            /** @var int Lowered entry limit. */
            protected const MAX_ENTRIES = 3;
            /** @var int Lowered size limit. */
            protected const MAX_UNPACKED_BYTES = 1000;
        });
        $import = function (string $path) use ($limited): void {
            $importer = new roles_importer('web', null, ['file' => $limited]);
            $importer->set_import_filename('roles.zip');
            $importer->set_import_filepath($path);
            ob_start();
            try {
                $importer->import_roles('file');
            } finally {
                ob_end_clean();
            }
        };
        $refused = function (array $entries, ?string $path = null) use ($import, $DB): void {
            $path = $path ?? $this->make_zip($entries);
            try {
                $import($path);
                $this->fail('An archive over the limits was imported.');
            } catch (moodle_exception $e) {
                $this->assertSame('error:archive_too_large', $e->errorcode);
            }
            $this->assertSame(['import_roles_file'], array_values(array_diff(scandir(dirname($path)), ['.', '..'])));
            $this->assertFalse($DB->record_exists('role', ['shortname' => 'over1']));
        };

        // Four entries, one over the entry limit, even when only three are presets.
        $refused([
            'over1.xml' => $this->role_xml('over1'), 'over2.xml' => $this->role_xml('over2'),
            'over3.xml' => $this->role_xml('over3'), 'notes.txt' => 'x',
        ]);
        // Presets unpacking to more bytes than allowed.
        $refused(['over1.xml' => $this->role_xml('over1'), 'big.xml' => str_repeat(' ', 1000)]);
        // A preset whose header declares 10 bytes and whose data unpacks to 5000.
        $path = $this->make_zip(['over1.xml' => $this->role_xml('over1') . str_repeat(' ', 5000)]);
        $this->declare_first_entry_size($path, 10);
        $refused([], $path);

        // Control: three entries within the size limit are imported, and nothing is written beside the upload.
        $path = $this->make_zip([
            'in1.xml' => $this->role_xml('in1'), 'in2.xml' => $this->role_xml('in2'), 'notes.txt' => str_repeat('x', 5000),
        ]);
        $import($path);
        $this->assertTrue($DB->record_exists('role', ['shortname' => 'in1']));
        $this->assertTrue($DB->record_exists('role', ['shortname' => 'in2']));
        $this->assertSame(['import_roles_file'], array_values(array_diff(scandir(dirname($path)), ['.', '..'])));
    }

    /**
     * One role file over the per-file limit refuses the upload, alone or inside a ZIP.
     *
     * @return void
     */
    public function test_role_file_over_its_limit_is_refused(): void {
        $this->resetAfterTest();
        $strategy = fn(string $path): file_roles_importer_strategy => new class ($path) extends file_roles_importer_strategy {
            /** @var int Lowered per-file limit. */
            protected const MAX_FILE_BYTES = 300;
        };
        $padded = fn(string $shortname, int $size): string => str_pad($this->role_xml($shortname), $size);
        $refused = function (string $path, string $errorcode) use ($strategy): void {
            try {
                $strategy($path)->get_roles();
                $this->fail('A role file over the limit was read.');
            } catch (moodle_exception $e) {
                $this->assertSame($errorcode, $e->errorcode);
            }
        };

        $refused($this->make_upload($padded('single', 301)), 'error:upload_too_large');
        $refused($this->make_zip(['a.xml' => $padded('a', 100), 'b.xml' => $padded('b', 301)]), 'error:upload_file_too_large');

        // Control: files of exactly the limit are read.
        $this->assertCount(1, $strategy($this->make_upload($padded('single', 300)))->get_roles());
        $zip = $this->make_zip(['a.xml' => $padded('a', 300), 'b.xml' => $padded('b', 300)]);
        $this->assertCount(2, $strategy($zip)->get_roles());
    }

    /**
     * Two ZIP entries with one name are each read, not the first one twice.
     *
     * @return void
     */
    public function test_zip_entries_are_read_by_position(): void {
        $this->resetAfterTest();
        $path = $this->make_zip(['a.xml' => $this->role_xml('first'), 'b.xml' => $this->role_xml('other')]);
        // Rename the second entry to the first one's name in both headers; the names have the same length.
        $bytes = file_get_contents($path);
        $this->assertSame(2, substr_count($bytes, 'b.xml'));
        file_put_contents($path, str_replace('b.xml', 'a.xml', $bytes));

        $roles = (new file_roles_importer_strategy($path))->get_roles();
        $this->assertSame(['first', 'other'], array_column(array_map(fn($role) => (array)$role, $roles), 'shortname'));
    }

    /**
     * A shortname in a CDATA section is read as core reads it; a document with a DOCTYPE is not a preset.
     *
     * @return void
     */
    public function test_shortname_cdata_and_doctype(): void {
        $this->resetAfterTest();
        $roles = (new file_roles_importer_strategy($this->make_upload(
            '<?xml version="1.0" encoding="UTF-8"?><role><shortname><![CDATA[cdatarole]]></shortname></role>'
        )))->get_roles();
        $this->assertSame('cdatarole', $roles[0]->shortname);

        $roles = (new file_roles_importer_strategy($this->make_upload(
            '<?xml version="1.0" encoding="UTF-8"?><!DOCTYPE role [<!ENTITY x "y">]><role><shortname>doc</shortname></role>'
        )))->get_roles();
        $this->assertTrue($roles[0]->invalid);
        $this->assertObjectNotHasProperty('shortname', $roles[0]);
    }
}
