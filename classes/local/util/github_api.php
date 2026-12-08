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
 * Utility class - GitHub API.
 *
 * File         github_api.php
 * Encoding     UTF-8
 *
 * @package     local_bulk_roles_importer
 *
 * @copyright   Agiledrop, 2025
 * @author      Agiledrop ltd. <developer@agiledrop.com>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_bulk_roles_importer\local\util;

use local_bulk_roles_importer\local\exception\provider_exception;
use stdClass;

/**
 * Definition class for GitHub API.
 */
class github_api extends gitprovider_api {
    /** @var int Deepest folder walked when the recursive listing is truncated. */
    protected const MAX_TREE_DEPTH = 64;

    /** @var int Most folder listings requested when the recursive listing is truncated. */
    protected const MAX_TREE_REQUESTS = 500;

    #[\Override]
    public function get_provider_name(): string {
        return 'github';
    }

    #[\Override]
    protected function set_url(): void {
        $this->url = $this->get_config_with_default('githuburl', 'https://api.github.com');
    }

    #[\Override]
    protected function set_token(): void {
        $this->token = $this->read_token('githubtoken');
    }

    #[\Override]
    protected function set_project(): void {
        // No default: an empty project means no repository, never a placeholder someone else may own.
        $this->project = trim($this->get_config_with_default('githubproject', ''), '/');
    }

    #[\Override]
    protected function set_mainbranch(): void {
        $this->mainbranch = $this->get_config_with_default('githubmain', 'main');
    }

    #[\Override]
    protected function get_headers(): array {
        $headers = [
            'Accept: application/vnd.github+json',
            'X-GitHub-Api-Version: 2022-11-28',
        ];
        if ($this->get_token() !== '') {
            $headers[] = 'Authorization: Bearer ' . $this->get_token();
        }
        return $headers;
    }

    /**
     * Base URL of the repository API, with owner and repository encoded.
     *
     * @return string
     * @throws provider_exception When the project is not in owner/repository form.
     */
    protected function get_repo_url(): string {
        $parts = explode('/', $this->get_project());
        if (count($parts) !== 2 || $parts[0] === '' || $parts[1] === '') {
            throw new provider_exception('error:provider_config', get_string('label:githubproject', 'local_bulk_roles_importer'));
        }
        return $this->get_url() . '/repos/' . rawurlencode($parts[0]) . '/' . rawurlencode($parts[1]);
    }

    #[\Override]
    protected function fetch_head(): stdClass {
        $url = $this->get_repo_url() . '/commits?' . $this->query(['sha' => $this->get_mainbranch(), 'per_page' => 1]);
        $commits = $this->request_list($url);
        if (empty($commits)) {
            throw $this->malformed($url, 'no commits on branch');
        }

        return (object)[
            'sha' => $this->require_string($commits[0], ['sha'], $url),
            'time' => $this->require_time($commits[0], ['commit', 'committer', 'date'], $url),
            'tree' => $this->require_string($commits[0], ['commit', 'tree', 'sha'], $url),
        ];
    }

    #[\Override]
    public function get_files(): array {
        $treesha = $this->get_head()->tree;
        $url = $this->get_repo_url() . '/git/trees/' . rawurlencode($treesha) . '?' . $this->query(['recursive' => 1]);
        $tree = $this->request_object($url);

        if (!empty($tree->truncated)) {
            // The recursive listing hit GitHub's limit: walk the folders one by one.
            $requests = 0;
            return $this->walk_tree($treesha, '', [], $requests, $this->get_preset_paths());
        }

        return $this->collect_xml_blobs($tree, $url, '');
    }

    /**
     * List XML files of a tree folder by folder.
     *
     * Bounded in depth and in requests, and refusing a folder that contains one of its own ancestors,
     * which a server other than GitHub's could answer. The same tree in two places is not a cycle: Git
     * stores identical folders once. Folders that cannot hold a file under the preset paths are skipped.
     *
     * @param string $treesha Tree id.
     * @param string $prefix Path of the tree inside the repository.
     * @param string[] $ancestors Tree ids from the root to this tree's parent.
     * @param int $requests Folder listings requested so far; increased by this walk.
     * @param string[] $paths Configured preset paths, or an empty array for the whole branch.
     * @return stdClass[]
     * @throws provider_exception
     */
    protected function walk_tree(string $treesha, string $prefix, array $ancestors, int &$requests, array $paths): array {
        $url = $this->get_repo_url() . '/git/trees/' . rawurlencode($treesha);
        if (in_array($treesha, $ancestors, true)) {
            throw $this->malformed($url, 'tree contains a cycle');
        }
        if (count($ancestors) > static::MAX_TREE_DEPTH) {
            throw $this->malformed($url, 'tree too deep');
        }
        if (++$requests > static::MAX_TREE_REQUESTS) {
            throw $this->malformed($url, 'too many folders to list; narrow the role preset paths');
        }
        $tree = $this->request_object($url);
        if (!empty($tree->truncated)) {
            throw $this->malformed($url, 'tree listing is truncated');
        }

        $files = $this->collect_xml_blobs($tree, $url, $prefix);
        $ancestors[] = $treesha;
        foreach ($tree->tree as $entry) {
            if ($entry instanceof stdClass && ($entry->type ?? '') === 'tree') {
                $path = $prefix . $this->require_string($entry, ['path'], $url);
                if (!$this->folder_may_hold_presets($path, $paths)) {
                    continue;
                }
                $sha = $this->require_string($entry, ['sha'], $url);
                $files = array_merge($files, $this->walk_tree($sha, $path . '/', $ancestors, $requests, $paths));
            }
        }
        return $files;
    }

    /**
     * Collect XML blob paths from a tree response.
     *
     * @param stdClass $tree Tree response.
     * @param string $url Request URL, for error messages.
     * @param string $prefix Path prefix.
     * @return stdClass[]
     * @throws provider_exception
     */
    protected function collect_xml_blobs(stdClass $tree, string $url, string $prefix): array {
        if (!isset($tree->tree) || !is_array($tree->tree)) {
            throw $this->malformed($url, 'missing tree');
        }

        $files = [];
        foreach ($tree->tree as $entry) {
            if (!$entry instanceof stdClass || ($entry->type ?? '') !== 'blob') {
                continue;
            }
            $path = $prefix . $this->require_string($entry, ['path'], $url);
            if ($this->is_xml_path($path)) {
                $files[] = (object)['path' => $path, 'revision' => $this->require_string($entry, ['sha'], $url)];
            }
        }
        return $files;
    }

    #[\Override]
    public function get_file_content(string $ref, string $filepath): string {
        $url = $this->get_repo_url() . '/contents/' . $this->encode_path_segments($filepath) . '?' .
            $this->query(['ref' => $ref]);
        // The file arrives in base64 inside a JSON envelope: four bytes for three, and room for the envelope.
        $file = $this->request_object($url, (int)ceil(static::MAX_FILE_BYTES * 4 / 3) + 65536);

        if (($file->type ?? '') !== 'file') {
            throw $this->malformed($url, 'not a file');
        }
        if (($file->encoding ?? '') !== 'base64') {
            throw $this->malformed($url, 'unsupported content encoding (file may be larger than 1 MB)');
        }
        $content = base64_decode(preg_replace('/\s+/', '', $this->require_string($file, ['content'], $url)), true);
        if ($content === false) {
            throw $this->malformed($url, 'invalid base64 content');
        }
        return $content;
    }
}
