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
 * Strategy to import roles from a file.
 *
 * File         file_roles_importer_strategy.php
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
use local_bulk_roles_importer\local\traits\role_file_processor;
use moodle_exception;
use ZipArchive;

/**
 * Roles importing strategy for a file.
 */
class file_roles_importer_strategy implements roles_importer_strategy_interface {
    use role_file_processor;

    /** @var string $importfilepath Uploaded file in a request-specific directory owned by the caller. */
    private string $importfilepath;

    /** @var int Most entries a ZIP may list; a preset per role, so far above any real site. */
    protected const MAX_ENTRIES = 1000;

    /** @var int Most bytes a ZIP's XML entries may hold unpacked, all of them together. */
    protected const MAX_UNPACKED_BYTES = 64 * 1024 * 1024;

    /** @var int Most bytes one role file may hold, alone or inside a ZIP, as a Git import allows. */
    protected const MAX_FILE_BYTES = 2 * 1024 * 1024;

    /** @var int Largest upload the form offers to take: a ZIP no larger than what it may unpack to. */
    public const MAX_UPLOAD_BYTES = self::MAX_UNPACKED_BYTES;

    /**
     * Constructor.
     *
     * @param string|null $importfilepath Uploaded file in a request-specific directory owned by the caller.
     * @throws coding_exception If no file path is given.
     */
    public function __construct(?string $importfilepath = null) {
        if ($importfilepath === null || $importfilepath === '') {
            throw new coding_exception('The file roles importer strategy requires an import file path.');
        }
        $this->importfilepath = $importfilepath;
    }

    #[\Override]
    public function get_name(): string {
        return 'file';
    }

    #[\Override]
    public function get_last_updated(): int {
        return time();
    }

    /**
     * Get roles from the uploaded XML or ZIP file.
     *
     * A ZIP file's XML entries are read in memory; nothing is unpacked to disk. The caller owns the
     * upload and removes it.
     *
     * @param callable|null $findapplied Not used by this strategy.
     * @return array
     * @throws moodle_exception If the archive is over its limits or the file cannot be read or parsed.
     */
    #[\Override]
    public function get_roles(?callable $findapplied = null): array {
        $importfilepath = $this->importfilepath;

        $zip = new ZipArchive();
        if ($zip->open($importfilepath) === true) {
            try {
                $roles = [];
                $bytes = 0;
                foreach ($this->list_xml_entries_within_limits($zip) as $index => $name) {
                    $role = $this->process_role_file_from_string($this->read_entry($zip, $index, $name, $bytes), $name, time());
                    // Show the name inside the ZIP.
                    $role->filename = basename($name);
                    $roles[] = $role;
                }
            } finally {
                $zip->close();
            }
            return $roles;
        }

        $size = is_file($importfilepath) && is_readable($importfilepath) ? filesize($importfilepath) : false;
        if ($size === false) {
            throw new moodle_exception('error:cannot_read_upload', 'local_bulk_roles_importer');
        }
        if ($size > static::MAX_FILE_BYTES) {
            throw new moodle_exception(
                'error:upload_too_large',
                'local_bulk_roles_importer',
                '',
                display_size(static::MAX_FILE_BYTES)
            );
        }
        $xml = @file_get_contents($importfilepath);
        if ($xml === false) {
            throw new moodle_exception('error:cannot_read_upload', 'local_bulk_roles_importer');
        }
        $xmlobject = simplexml_load_string($xml, \SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        if ($xmlobject === false) {
            throw new moodle_exception('error:invalid_file_format', 'local_bulk_roles_importer');
        }

        $role = $this->process_role_file_from_string($xml, $importfilepath, time());
        // A single upload falls back to the uploaded file name.
        $role->filename = null;

        return [$role];
    }

    /**
     * Count the archive's entries before anything is read, and name its XML entries.
     *
     * At most {@see self::MAX_ENTRIES} entries; their size is not taken from the listing, which is
     * the archive's own claim, but counted by {@see self::read_entry()} as each entry is read. An
     * entry the listing cannot describe refuses the whole archive.
     *
     * @param ZipArchive $zip Open archive.
     * @return array Names of the XML entries keyed by their index, in archive order; two entries may
     *     share a name, so they are read by index.
     * @throws moodle_exception error:archive_too_large or error:extract_failed.
     */
    protected function list_xml_entries_within_limits(ZipArchive $zip): array {
        if ($zip->numFiles > static::MAX_ENTRIES) {
            throw new moodle_exception('error:archive_too_large', 'local_bulk_roles_importer', '', $this->limits());
        }

        $names = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $stat = $zip->statIndex($i);
            if ($stat === false) {
                throw new moodle_exception('error:extract_failed', 'local_bulk_roles_importer');
            }
            if (strtolower(pathinfo($stat['name'], PATHINFO_EXTENSION)) === 'xml' && !str_ends_with($stat['name'], '/')) {
                $names[$i] = $stat['name'];
            }
        }
        return $names;
    }

    /**
     * The archive limits, as the error:archive_too_large string shows them.
     *
     * @return \stdClass files and size.
     */
    protected function limits(): \stdClass {
        return (object)['files' => static::MAX_ENTRIES, 'size' => display_size(static::MAX_UNPACKED_BYTES)];
    }

    /**
     * The refusal of a role file over {@see self::MAX_FILE_BYTES}.
     *
     * @param string $file File or entry name.
     * @return moodle_exception
     */
    protected function file_too_large(string $file): moodle_exception {
        return new moodle_exception('error:upload_file_too_large', 'local_bulk_roles_importer', '', (object)[
            'file' => $file,
            'size' => display_size(static::MAX_FILE_BYTES),
        ]);
    }

    /**
     * Read one entry, counting what it really unpacks to against {@see self::MAX_FILE_BYTES} and
     * {@see self::MAX_UNPACKED_BYTES}.
     *
     * The size an entry declares in the archive is not what its compressed data unpacks to, so the
     * limits are applied to the bytes read: this entry's, and all entries' of the archive together.
     *
     * @param ZipArchive $zip Open archive.
     * @param int $index Entry index.
     * @param string $name Entry name, for messages.
     * @param int $bytes Bytes read from the archive so far; increased by this entry.
     * @return string Entry content.
     * @throws moodle_exception error:archive_too_large, error:upload_file_too_large or error:extract_failed.
     */
    protected function read_entry(ZipArchive $zip, int $index, string $name, int &$bytes): string {
        $stream = $zip->getStreamIndex($index);
        if ($stream === false) {
            throw new moodle_exception('error:extract_failed', 'local_bulk_roles_importer');
        }
        $content = '';
        try {
            while (!feof($stream)) {
                $chunk = fread($stream, 65536);
                if ($chunk === false) {
                    throw new moodle_exception('error:extract_failed', 'local_bulk_roles_importer');
                }
                $bytes += strlen($chunk);
                if ($bytes > static::MAX_UNPACKED_BYTES) {
                    throw new moodle_exception('error:archive_too_large', 'local_bulk_roles_importer', '', $this->limits());
                }
                $content .= $chunk;
                if (strlen($content) > static::MAX_FILE_BYTES) {
                    throw $this->file_too_large(basename($name));
                }
            }
        } finally {
            fclose($stream);
        }
        return $content;
    }
}
