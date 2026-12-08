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
 * PHPUnit tests for Git provider APIs.
 *
 * File         gitprovider_api_test.php
 * Encoding     UTF-8
 *
 * @package     local_bulk_roles_importer
 * @copyright   Agiledrop, 2025
 * @author      Agiledrop ltd. <developer@agiledrop.com>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_bulk_roles_importer;

use advanced_testcase;
use local_bulk_roles_importer\local\exception\provider_exception;
use local_bulk_roles_importer\local\util\github_api;
use local_bulk_roles_importer\local\util\gitlab_api;

/**
 * Unit tests for the GitHub and GitLab provider APIs, using a fake HTTP transport.
 *
 * @package     local_bulk_roles_importer
 * @copyright   Agiledrop, 2025
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\local_bulk_roles_importer\local\util\gitprovider_api::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_bulk_roles_importer\local\util\github_api::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_bulk_roles_importer\local\util\gitlab_api::class)]
final class gitprovider_api_test extends advanced_testcase {
    /** @var string GitHub repository API base used by the fakes. */
    private const GH = 'https://api.example.test/repos/owner/repo';

    /** @var string GitLab project API base used by the fakes. */
    private const GL = 'https://gitlab.example.test/api/v4/projects/group%2Fsub%2Froles';

    /**
     * Set up.
     *
     * @return void
     */
    public function setUp(): void {
        parent::setUp();
        $this->resetAfterTest(true);
    }

    /**
     * Fake GitHub API.
     *
     * @param array $responses Map of URL => [status, body, location]; arrays are JSON encoded.
     * @param string $project Configured project.
     * @param string $url Configured API URL.
     * @return github_api
     */
    private function github(
        array $responses,
        string $project = 'owner/repo',
        string $url = 'https://api.example.test/'
    ): github_api {
        set_config('githuburl', $url, 'local_bulk_roles_importer');
        set_config('githubtoken', 'secret-token', 'local_bulk_roles_importer');
        set_config('githubproject', $project, 'local_bulk_roles_importer');
        set_config('githubmain', 'main', 'local_bulk_roles_importer');

        return new class ($responses) extends github_api {
            /** @var array Requested URLs. */
            public array $requested = [];
            /** @var array Byte cap of each request, by URL. */
            public array $maxbytes = [];
            /** @var array Responses. */
            private array $responses;

            /**
             * Constructor.
             *
             * @param array $responses
             */
            public function __construct(array $responses) {
                $this->responses = $responses;
                parent::__construct();
            }

            /**
             * Fake transport.
             *
             * @param string $url
             * @param int $maxbytes
             * @return \stdClass
             */
            protected function http_get(string $url, int $maxbytes = 0): \stdClass {
                $this->requested[] = $url;
                $this->maxbytes[$url] = $maxbytes;
                [$status, $body, $location] = ($this->responses[$url] ?? [404, ['message' => 'Not Found']]) + [2 => ''];
                $body = is_string($body) ? $body : json_encode($body);
                return (object)['status' => $status, 'body' => $body, 'error' => '', 'location' => $location];
            }
        };
    }

    /**
     * Fake GitLab API.
     *
     * @param array $responses Map of URL => [status, body, location]; arrays are JSON encoded.
     * @param string $branch Configured branch.
     * @param string $project Configured project.
     * @return gitlab_api
     */
    private function gitlab(array $responses, string $branch = 'main', string $project = 'group/sub/roles'): gitlab_api {
        set_config('gitlaburl', 'https://gitlab.example.test', 'local_bulk_roles_importer');
        set_config('gitlabtoken', 'secret-token', 'local_bulk_roles_importer');
        set_config('gitlabproject', $project, 'local_bulk_roles_importer');
        set_config('gitlabmain', $branch, 'local_bulk_roles_importer');

        return new class ($responses) extends gitlab_api {
            /** @var array Requested URLs. */
            public array $requested = [];
            /** @var array Byte cap of each request, by URL. */
            public array $maxbytes = [];
            /** @var array Responses. */
            private array $responses;

            /**
             * Constructor.
             *
             * @param array $responses
             */
            public function __construct(array $responses) {
                $this->responses = $responses;
                parent::__construct();
            }

            /**
             * Fake transport.
             *
             * @param string $url
             * @param int $maxbytes
             * @return \stdClass
             */
            protected function http_get(string $url, int $maxbytes = 0): \stdClass {
                $this->requested[] = $url;
                $this->maxbytes[$url] = $maxbytes;
                [$status, $body, $location] = ($this->responses[$url] ?? [404, ['message' => '404 Not Found']]) + [2 => ''];
                $body = is_string($body) ? $body : json_encode($body);
                return (object)['status' => $status, 'body' => $body, 'error' => '', 'location' => $location];
            }
        };
    }

    /**
     * GitHub head commit response.
     *
     * @return array
     */
    private function github_head(): array {
        return [self::GH . '/commits?sha=main&per_page=1' => [200, [[
            'sha' => 'head1',
            'commit' => ['committer' => ['date' => '2026-01-01T00:00:00Z'], 'tree' => ['sha' => 'tree1']],
        ]]]];
    }

    /**
     * GitHub lists only XML blobs, including nested ones.
     *
     * @return void
     */
    public function test_github_lists_nested_xml_blobs_only(): void {
        $api = $this->github($this->github_head() + [
            self::GH . '/git/trees/tree1?recursive=1' => [200, ['truncated' => false, 'tree' => [
                ['path' => 'README.md', 'type' => 'blob', 'sha' => 'x'],
                ['path' => 'roles', 'type' => 'tree', 'sha' => 't2'],
                ['path' => 'roles/a.xml', 'type' => 'blob', 'sha' => 'x'],
                ['path' => 'roles/deep/b.XML', 'type' => 'blob', 'sha' => 'x'],
                ['path' => 'folder.xml', 'type' => 'tree', 'sha' => 't3'],
            ]]],
        ]);

        $this->assertEquals([
            (object)['path' => 'roles/a.xml', 'revision' => 'x'],
            (object)['path' => 'roles/deep/b.XML', 'revision' => 'x'],
        ], $api->get_files());
    }

    /**
     * A truncated recursive tree is walked folder by folder.
     *
     * @return void
     */
    public function test_github_walks_truncated_tree(): void {
        $api = $this->github($this->github_head() + [
            self::GH . '/git/trees/tree1?recursive=1' => [200, ['truncated' => true, 'tree' => []]],
            self::GH . '/git/trees/tree1' => [200, ['truncated' => false, 'tree' => [
                ['path' => 'a.xml', 'type' => 'blob', 'sha' => 'x'],
                ['path' => 'sub', 'type' => 'tree', 'sha' => 'sub1'],
            ]]],
            self::GH . '/git/trees/sub1' => [200, ['truncated' => false, 'tree' => [
                ['path' => 'b.xml', 'type' => 'blob', 'sha' => 'x'],
                ['path' => 'notes.txt', 'type' => 'blob', 'sha' => 'x'],
            ]]],
        ]);

        $this->assertSame(['a.xml', 'sub/b.xml'], array_column($api->get_files(), 'path'));
    }

    /**
     * GitHub skips blobs that are already applied and fetches changed paths at the branch head.
     *
     * @return void
     */
    public function test_github_only_fetches_blobs_that_need_applying(): void {
        $xml = '<role><shortname>changed</shortname></role>';
        $api = $this->github($this->github_head() + [
            self::GH . '/git/trees/tree1?recursive=1' => [200, ['tree' => [
                ['path' => 'roles/unchanged.xml', 'type' => 'blob', 'sha' => 'stored'],
                ['path' => 'roles/my role.xml', 'type' => 'blob', 'sha' => 'new'],
            ]]],
            self::GH . '/contents/roles/my%20role.xml?ref=head1' => [200, [
                'type' => 'file', 'encoding' => 'base64', 'content' => chunk_split(base64_encode($xml), 4, "\n"),
            ]],
        ]);

        [$unchanged, $changed] = $api->get_roles(
            fn($source) => $source->revision === 'stored' ? (object)['shortname' => 'unchanged'] : null
        );
        $this->assertTrue($unchanged->unchanged);
        $this->assertSame('new', $changed->source->revision);
        $this->assertSame($xml, $changed->xml);
        $this->assertSame([
            self::GH . '/commits?sha=main&per_page=1',
            self::GH . '/git/trees/tree1?recursive=1',
            self::GH . '/contents/roles/my%20role.xml?ref=head1',
        ], $api->requested);
    }

    /**
     * Folder and exact file selections include only their matches, even when paths overlap.
     */
    public function test_github_filters_folders_and_files_before_download(): void {
        $paths = " roles/team/ \r\nroles/team/deep/teacher.xml\n\nextras/student.xml";
        set_config('githubpaths', $paths, 'local_bulk_roles_importer');
        $teacher = '<role><shortname>teacher</shortname></role>';
        $student = '<role><shortname>student</shortname></role>';
        $api = $this->github($this->github_head() + [
            self::GH . '/git/trees/tree1?recursive=1' => [200, ['tree' => [
                ['path' => 'roles/team/deep/teacher.xml', 'type' => 'blob', 'sha' => '1'],
                ['path' => 'roles/teams/other.xml', 'type' => 'blob', 'sha' => '2'],
                ['path' => 'extras/student.xml', 'type' => 'blob', 'sha' => '3'],
                ['path' => 'extras/other.xml', 'type' => 'blob', 'sha' => '4'],
            ]]],
            self::GH . '/contents/roles/team/deep/teacher.xml?ref=head1' => [200, [
                'type' => 'file', 'encoding' => 'base64', 'content' => base64_encode($teacher),
            ]],
            self::GH . '/contents/extras/student.xml?ref=head1' => [200, [
                'type' => 'file', 'encoding' => 'base64', 'content' => base64_encode($student),
            ]],
        ]);

        $this->assertSame(['teacher', 'student'], array_column($api->get_roles(), 'shortname'));
        $this->assertSame([
            self::GH . '/commits?sha=main&per_page=1',
            self::GH . '/git/trees/tree1?recursive=1',
            self::GH . '/contents/roles/team/deep/teacher.xml?ref=head1',
            self::GH . '/contents/extras/student.xml?ref=head1',
        ], $api->requested);
    }

    /**
     * Unmatched paths prevent even the matched presets from being downloaded.
     */
    public function test_github_rejects_unmatched_preset_paths(): void {
        set_config('githubpaths', "roles/teacher.xml\nroles/typo", 'local_bulk_roles_importer');
        $api = $this->github($this->github_head() + [
            self::GH . '/git/trees/tree1?recursive=1' => [200, ['tree' => [
                ['path' => 'roles/teacher.xml', 'type' => 'blob', 'sha' => '1'],
            ]]],
        ]);

        try {
            $api->get_roles();
            $this->fail('Expected an unmatched path error');
        } catch (provider_exception $e) {
            $this->assertSame('error:preset_paths_unmatched', $e->errorcode);
            $this->assertStringContainsString('roles/typo', $e->getMessage());
        }
        $this->assertCount(2, $api->requested);
    }

    /**
     * An absolute or parent-relative path cannot select the full repository by mistake.
     */
    public function test_github_rejects_parent_relative_preset_path(): void {
        set_config('githubpaths', '../roles', 'local_bulk_roles_importer');
        $api = $this->github([]);

        $this->expectException(provider_exception::class);
        $this->expectExceptionMessage('Invalid role preset path "../roles"');
        $api->get_roles();
    }

    /**
     * HTTP errors are reported with status and provider message, never the token.
     *
     * @return void
     */
    public function test_github_http_error_is_reported_without_token(): void {
        $api = $this->github([self::GH . '/commits?sha=main&per_page=1' => [401, ['message' => 'Bad credentials']]]);

        try {
            $api->get_head();
            $this->fail('Expected exception');
        } catch (provider_exception $e) {
            $this->assertStringContainsString('401', $e->getMessage());
            $this->assertStringContainsString('Bad credentials', $e->getMessage());
            $this->assertStringNotContainsString('secret-token', $e->getMessage());
            $this->assertStringNotContainsString('api.example.test', $e->getMessage());
        }
    }

    /**
     * Malformed responses are rejected before their contents are read.
     *
     * @return void
     */
    public function test_github_malformed_response_is_rejected(): void {
        $api = $this->github($this->github_head() + [
            self::GH . '/git/trees/tree1?recursive=1' => [200, '<html>proxy error</html>'],
        ]);

        $this->expectException(provider_exception::class);
        $this->expectExceptionMessage('expected a JSON object');
        $api->get_files();
    }

    /**
     * A GitHub project must be owner/repository.
     *
     * @return void
     */
    public function test_github_rejects_invalid_project(): void {
        $api = $this->github([], 'group/sub/roles');

        $this->expectException(provider_exception::class);
        $api->get_head();
    }

    /**
     * GitLab follows pagination, lists nested XML blobs only and encodes the branch.
     *
     * @return void
     */
    public function test_gitlab_paginates_tree_and_encodes_branch(): void {
        $page1 = [];
        for ($i = 0; $i < 100; $i++) {
            $page1[] = ['path' => "roles/r{$i}." . ($i % 2 ? 'xml' : 'txt'), 'type' => 'blob', 'id' => "blob{$i}"];
        }
        $page1[0] = ['path' => 'roles', 'type' => 'tree'];
        $api = $this->gitlab([
            self::GL . '/repository/branches/feature%2Froles' => [200, [
                'commit' => ['id' => 'head1', 'committed_date' => '2026-01-01T00:00:00Z'],
            ]],
            self::GL . '/repository/tree?ref=head1&recursive=true&per_page=100&page=1' => [200, $page1],
            self::GL . '/repository/tree?ref=head1&recursive=true&per_page=100&page=2' => [200, [
                ['path' => 'roles/deep/last.xml', 'type' => 'blob', 'id' => 'lastblob'],
            ]],
        ], 'feature/roles');

        $files = $api->get_files();
        $this->assertCount(51, $files);
        $this->assertSame('roles/r1.xml', $files[0]->path);
        $this->assertEquals((object)['path' => 'roles/deep/last.xml', 'revision' => 'lastblob'], end($files));
    }

    /**
     * GitLab content uses the encoded file path.
     *
     * @return void
     */
    public function test_gitlab_file_content(): void {
        $api = $this->gitlab([
            self::GL . '/repository/files/roles%2Fa.xml/raw?ref=head1' => [200, '<role/>'],
        ]);

        $this->assertSame('<role/>', $api->get_file_content('head1', 'roles/a.xml'));
    }

    /**
     * A file that cannot be fetched is returned as a failed role; other files still load.
     *
     * @return void
     */
    public function test_get_roles_reports_fetch_failure_per_file(): void {
        set_config('gitlabpaths', "ok.xml\nbroken.xml", 'local_bulk_roles_importer');
        set_config('githubpaths', 'unrelated.xml', 'local_bulk_roles_importer');
        $xml = '<?xml version="1.0"?><role><shortname>gitrole</shortname></role>';
        $api = $this->gitlab([
            self::GL . '/repository/branches/main' => [200, [
                'commit' => ['id' => 'head1', 'committed_date' => '2026-01-01T00:00:00Z'],
            ]],
            self::GL . '/repository/tree?ref=head1&recursive=true&per_page=100&page=1' => [200, [
                ['path' => 'ok.xml', 'type' => 'blob', 'id' => 'rev1'],
                ['path' => 'broken.xml', 'type' => 'blob', 'id' => 'rev2'],
                ['path' => 'unrelated.xml', 'type' => 'blob', 'id' => 'rev3'],
            ]],
            self::GL . '/repository/files/ok.xml/raw?ref=head1' => [200, $xml],
            self::GL . '/repository/files/broken.xml/raw?ref=head1' => [500, ['message' => 'boom']],
        ]);

        $roles = $api->get_roles();
        $this->assertCount(2, $roles);
        [$ok, $broken] = $roles;

        $this->assertSame('gitrole', $ok->shortname);
        $this->assertEquals((object)[
            'provider' => 'gitlab', 'endpoint' => 'https://gitlab.example.test',
            'repository' => 'group/sub/roles', 'branch' => 'main', 'path' => 'ok.xml',
            'revision' => 'rev1',
        ], $ok->source);
        $this->assertTrue($broken->invalid);
        $this->assertStringContainsString('500', $broken->fetcherror);
        $this->assertSame('broken.xml', $broken->filename);
    }

    /**
     * A redirect within the configured origin is followed, absolute or relative.
     *
     * @return void
     */
    public function test_redirect_within_origin_is_followed(): void {
        $moved = 'https://api.example.test/repositories/42/commits?sha=main&per_page=1';
        $api = $this->github([
            self::GH . '/commits?sha=main&per_page=1' => [301, '', $moved],
            $moved => [307, '', '/repositories/42/commits/final'],
            'https://api.example.test/repositories/42/commits/final' => [200, [[
                'sha' => 'head1',
                'commit' => ['committer' => ['date' => '2026-01-01T00:00:00Z'], 'tree' => ['sha' => 'tree1']],
            ]]],
        ]);

        $this->assertSame('head1', $api->get_head()->sha);
        $this->assertCount(3, $api->requested);
    }

    /**
     * A redirect to another origin is not followed, so the token is never sent there.
     *
     * Each case differs from the configured origin in one part only; the control in the same test
     * follows a redirect to the configured origin itself.
     *
     * @return void
     */
    public function test_redirect_to_another_origin_is_refused(): void {
        $head = self::GH . '/commits?sha=main&per_page=1';
        $targets = [
            'https://elsewhere.example.test/repos/owner/repo/commits',
            'http://api.example.test/repos/owner/repo/commits',
            'https://api.example.test:8443/repos/owner/repo/commits',
            'https://user@api.example.test/repos/owner/repo/commits',
            '//elsewhere.example.test/repos/owner/repo/commits',
            '',
        ];
        foreach ($targets as $target) {
            $api = $this->github([$head => [302, '', $target], $target => [200, []]]);
            try {
                $api->get_head();
                $this->fail("Redirect to '{$target}' was followed.");
            } catch (provider_exception $e) {
                $this->assertSame('error:provider_redirect', $e->errorcode, $target);
                $this->assertSame([$head], $api->requested, $target);
            }
        }

        // Control: the same redirect into the configured origin is followed.
        $same = 'https://api.example.test/repos/owner/repo/commits';
        $api = $this->github([$head => [302, '', $same], $same => [200, [[
            'sha' => 'head1',
            'commit' => ['committer' => ['date' => '2026-01-01T00:00:00Z'], 'tree' => ['sha' => 'tree1']],
        ]]]]);
        $this->assertSame('head1', $api->get_head()->sha);
        $this->assertSame([$head, $same], $api->requested);
    }

    /**
     * Redirects are followed at most three times.
     *
     * @return void
     */
    public function test_redirect_chain_is_bounded(): void {
        $base = 'https://api.example.test/hop';
        $responses = [self::GH . '/commits?sha=main&per_page=1' => [302, '', $base . '1']];
        for ($i = 1; $i <= 4; $i++) {
            $responses[$base . $i] = [302, '', $base . ($i + 1)];
        }
        $responses[$base . '4'] = [200, [[
            'sha' => 'head1',
            'commit' => ['committer' => ['date' => '2026-01-01T00:00:00Z'], 'tree' => ['sha' => 'tree1']],
        ]]];
        $responses[$base . '3'] = [302, '', $base . '4'];

        // Control: three redirects reach the answer.
        $responses[self::GH . '/commits?sha=main&per_page=1'] = [302, '', $base . '2'];
        $api = $this->github($responses);
        $this->assertSame('head1', $api->get_head()->sha);

        // A fourth one is refused.
        $responses[self::GH . '/commits?sha=main&per_page=1'] = [302, '', $base . '1'];
        $responses[$base . '1'] = [302, '', $base . '2'];
        $api = $this->github($responses);
        try {
            $api->get_head();
            $this->fail('A fourth redirect was followed.');
        } catch (provider_exception $e) {
            $this->assertSame('error:provider_redirect', $e->errorcode);
            $this->assertCount(4, $api->requested);
        }
    }

    /**
     * An http API URL, or one saved without a scheme, is asked over https, so the token never travels in clear.
     *
     * @return void
     */
    public function test_http_url_is_asked_over_https(): void {
        foreach (['HTTP://api.example.test/', 'api.example.test'] as $url) {
            $api = $this->github($this->github_head(), 'owner/repo', $url);

            $this->assertSame('head1', $api->get_head()->sha, $url);
            $this->assertSame([self::GH . '/commits?sha=main&per_page=1'], $api->requested, $url);
        }
    }

    /**
     * Every request is bounded in time and size, and \curl follows no redirect itself.
     *
     * @return void
     */
    public function test_requests_are_bounded(): void {
        $api = new class extends github_api {
            /**
             * Expose the request options.
             *
             * @param int $maxbytes
             * @param bool $toolarge
             * @return array
             */
            public function options(int $maxbytes, bool &$toolarge): array {
                return $this->curl_options($maxbytes, $toolarge);
            }
        };
        $toolarge = false;
        $options = $api->options(100, $toolarge);

        // Core's \curl does not check the server's certificate unless asked.
        $this->assertTrue($options['CURLOPT_SSL_VERIFYPEER']);
        $this->assertSame(2, $options['CURLOPT_SSL_VERIFYHOST']);
        $this->assertSame(0, $options['CURLOPT_FOLLOWLOCATION']);
        $this->assertGreaterThan(0, $options['CURLOPT_TIMEOUT']);
        $this->assertGreaterThan(0, $options['CURLOPT_CONNECTTIMEOUT']);
        $this->assertSame('identity', $options['CURLOPT_ENCODING']);
        $this->assertFalse($options['CURLOPT_NOPROGRESS']);
        $abort = $options['CURLOPT_PROGRESSFUNCTION'];
        $this->assertSame(0, $abort(null, 100, 100));
        $this->assertFalse($toolarge);
        // A body that arrives over the cap, or that announces one, is aborted at once.
        $this->assertSame(1, $abort(null, 0, 101));
        $this->assertTrue($toolarge);
        $toolarge = false;
        $this->assertSame(1, $abort(null, 101, 0));
        $this->assertTrue($toolarge);
        // A call with zeros after the abort, as libcurl may make while tearing down, keeps the reason.
        $abort(null, 0, 0);
        $this->assertTrue($toolarge);
    }

    /**
     * A role file is fetched under the per-file cap, a listing under the general one.
     *
     * @return void
     */
    public function test_file_fetches_are_capped_per_file(): void {
        // A redirect within the origin keeps the cap on its next hop.
        $raw = self::GL . '/repository/files/roles%2Fa.xml/raw?ref=abc';
        $moved = 'https://gitlab.example.test/blobs/a.xml';
        $gitlab = $this->gitlab([$raw => [302, '', $moved], $moved => [200, '<role/>']]);
        $this->assertSame('<role/>', $gitlab->get_file_content('abc', 'roles/a.xml'));
        $this->assertSame([$raw => 2 * 1024 * 1024, $moved => 2 * 1024 * 1024], $gitlab->maxbytes);

        $github = $this->github($this->github_head() + [self::GH . '/contents/roles/a.xml?ref=head1' => [200, [
            'type' => 'file', 'encoding' => 'base64', 'content' => base64_encode('<role/>'),
        ]]]);
        $github->get_file_content('head1', 'roles/a.xml');
        $github->get_head();
        // Base64 inside a JSON envelope: four bytes for three, plus room for the envelope.
        $envelope = (int)ceil(2 * 1024 * 1024 * 4 / 3) + 65536;
        $this->assertSame($envelope, $github->maxbytes[self::GH . '/contents/roles/a.xml?ref=head1']);
        $this->assertSame(32 * 1024 * 1024, $github->maxbytes[self::GH . '/commits?sha=main&per_page=1']);
    }

    /**
     * No repository configured means no request: the placeholder repository of older releases is gone.
     *
     * @return void
     */
    public function test_a_repository_must_be_configured(): void {
        foreach (['github', 'gitlab'] as $provider) {
            $api = ($provider === 'github') ? $this->github([], '') : $this->gitlab([], 'main', '');
            $this->assertSame('', $api->get_project());
            try {
                $api->get_roles();
                $this->fail("{$provider}: an import ran without a repository");
            } catch (provider_exception $e) {
                $this->assertSame('error:provider_config', $e->errorcode, $provider);
            }
            $this->assertSame([], $api->requested, $provider);
        }
    }

    /**
     * The token is stored encrypted and sent decrypted; one that cannot be decrypted is never sent.
     *
     * @return void
     */
    public function test_token_is_decrypted_before_it_is_sent(): void {
        $headers = function (string $stored): array {
            set_config('githuburl', 'https://api.example.test/', 'local_bulk_roles_importer');
            set_config('githubproject', 'owner/repo', 'local_bulk_roles_importer');
            set_config('githubtoken', $stored, 'local_bulk_roles_importer');
            $api = new class extends github_api {
                /**
                 * Expose the request headers.
                 *
                 * @return array
                 */
                public function headers(): array {
                    return $this->get_headers();
                }
            };
            return $api->headers();
        };

        $this->assertContains('Authorization: Bearer ghp_stored', $headers(\core\encryption::encrypt('ghp_stored')));
        // A token saved before encryption, not yet migrated, still works.
        $this->assertContains('Authorization: Bearer ghp_plain', $headers('ghp_plain'));
        try {
            $headers('sodium:' . base64_encode(str_repeat('x', 40)));
            $this->fail('A token that cannot be decrypted was used');
        } catch (provider_exception $e) {
            $this->assertSame('error:provider_config', $e->errorcode);
        }
    }

    /**
     * The API URL must be a plain https URL: no other scheme, credentials, query or fragment.
     *
     * @return void
     */
    public function test_api_url_must_be_plain_https(): void {
        $bad = ['ftp://api.example.test/', '/api', 'https://user:pass@api.example.test/', 'https://api.example.test/?a=1',
            'https://api.example.test/#top', 'https:///nohost'];
        foreach ($bad as $url) {
            $api = $this->github($this->github_head(), 'owner/repo', $url);
            try {
                $api->get_head();
                $this->fail("A request went to {$url}");
            } catch (provider_exception $e) {
                $this->assertSame('error:provider_config', $e->errorcode, $url);
            }
            $this->assertSame([], $api->requested, $url);
        }
        // Control: a path is allowed, as GitHub Enterprise and GitLab under a folder use.
        $head = $this->github_head()[self::GH . '/commits?sha=main&per_page=1'];
        $api = $this->github(
            ['https://git.example.test/api/v3/repos/owner/repo/commits?sha=main&per_page=1' => $head],
            'owner/repo',
            'https://git.example.test/api/v3'
        );
        $this->assertSame('head1', $api->get_head()->sha);
    }

    /**
     * A URL the site's cURL security settings block is reported as blocked, not as an unknown error.
     *
     * @return void
     */
    public function test_blocked_url_reports_why(): void {
        $api = new class extends github_api {
            /**
             * Expose the transport error.
             *
             * @param \curl $curl
             * @return string
             */
            public function error(\curl $curl): string {
                return $this->transport_error($curl);
            }
        };
        $curl = function (string $error, int $errno): \curl {
            $curl = new class ($errno) extends \curl {
                /** @var int Error number. */
                private int $fakeerrno;

                /**
                 * Constructor.
                 *
                 * @param int $errno
                 */
                public function __construct(int $errno) {
                    parent::__construct();
                    $this->fakeerrno = $errno;
                }

                /**
                 * Error number of the last request.
                 *
                 * @return int
                 */
                public function get_errno() {
                    return $this->fakeerrno;
                }
            };
            $curl->error = $error;
            return $curl;
        };

        // Core's curl class sets the error of a URL the site blocks, with no errno (curl::request() in lib/filelib.php).
        $blocked = get_string('curlsecurityurlblocked', 'admin');
        $this->assertSame($blocked, $api->error($curl($blocked, 0)));
        $this->assertSame('Could not resolve host', $api->error($curl('Could not resolve host', 6)));
        $this->assertSame('cURL error 28', $api->error($curl('', 28)));
        // The text is one line, whoever wrote it.
        $this->assertSame('Could not connect: x', $api->error($curl("Could not connect:\r\n\u{202E}x\n", 7)));
        // Control: a request that worked has no error.
        $this->assertSame('', $api->error($curl('', 0)));
    }

    /**
     * A redirect whose Location carries spaces or control characters is not followed.
     *
     * @return void
     */
    public function test_redirect_with_whitespace_is_refused(): void {
        $api = $this->github([self::GH . '/commits?sha=main&per_page=1' => [302, [], 'https://api.example.test/x y']]);
        try {
            $api->get_head();
            $this->fail('A redirect with a space was followed');
        } catch (provider_exception $e) {
            $this->assertSame('error:provider_redirect', $e->errorcode);
        }
        $this->assertCount(1, $api->requested);
    }

    /**
     * An error names the endpoint without its query string, and the provider's message on one line.
     *
     * @return void
     */
    public function test_error_is_one_line_without_query(): void {
        $message = "Bad\ncredentials\r\x1b[31m\u{85}\u{202E}";
        $api = $this->github([self::GH . '/commits?sha=main&per_page=1' => [401, ['message' => $message]]]);
        try {
            $api->get_head();
            $this->fail('No error');
        } catch (provider_exception $e) {
            $this->assertSame('error:provider_request', $e->errorcode);
            $this->assertStringContainsString('/repos/owner/repo/commits', $e->getMessage());
            $this->assertStringNotContainsString('per_page', $e->getMessage());
            $this->assertStringContainsString('Bad credentials', $e->getMessage());
            $this->assertDoesNotMatchRegularExpression('/[\x00-\x1F\x7F]/', $e->getMessage());
            $this->assertDoesNotMatchRegularExpression('/[\p{Cc}\x{202E}]/u', $e->getMessage());
        }
    }

    /**
     * Walking a truncated GitHub tree is bounded in depth and requests, refuses a cycle, and skips
     * folders the preset paths exclude.
     *
     * @return void
     */
    public function test_github_tree_walk_is_bounded(): void {
        $this->github([]);
        $tree = fn(array $entries): array => [200, ['truncated' => false, 'tree' => array_map(
            fn($entry) => ['path' => $entry[0], 'type' => $entry[1], 'sha' => $entry[2]],
            $entries
        )]];
        $walk = function (array $trees, string $paths = '') use ($tree): github_api {
            set_config('githubpaths', $paths, 'local_bulk_roles_importer');
            $responses = $this->github_head();
            $responses[self::GH . '/git/trees/tree1?recursive=1'] = [200, ['truncated' => true, 'tree' => []]];
            foreach ($trees as $sha => $entries) {
                $responses[self::GH . '/git/trees/' . $sha] = $tree($entries);
            }
            return new class ($responses) extends github_api {
                /** @var int Lowered depth limit. */
                protected const MAX_TREE_DEPTH = 2;
                /** @var int Lowered request limit. */
                protected const MAX_TREE_REQUESTS = 4;
                /** @var array Requested URLs. */
                public array $requested = [];
                /** @var array Responses. */
                private array $responses;

                /**
                 * Constructor.
                 *
                 * @param array $responses
                 */
                public function __construct(array $responses) {
                    $this->responses = $responses;
                    parent::__construct();
                }

                /**
                 * Fake transport.
                 *
                 * @param string $url
                 * @param int $maxbytes
                 * @return \stdClass
                 */
                protected function http_get(string $url, int $maxbytes = 0): \stdClass {
                    $this->requested[] = $url;
                    [$status, $body] = $this->responses[$url] ?? [404, ['message' => 'Not Found']];
                    return (object)['status' => $status, 'body' => json_encode($body), 'error' => '', 'location' => ''];
                }
            };
        };
        $refused = function (github_api $api, string $why): void {
            try {
                $api->get_files();
                $this->fail("A tree walk was not refused: {$why}");
            } catch (provider_exception $e) {
                $this->assertSame('error:provider_response', $e->errorcode, $why);
                $this->assertStringContainsString($why, $e->getMessage());
            }
        };
        $paths = fn(github_api $api): array => array_column(array_map(fn($file) => (array)$file, $api->get_files()), 'path');

        // A folder nested two levels deep is walked; three levels is refused.
        $this->assertSame(['a/b/r.xml'], $paths($walk([
            'tree1' => [['a', 'tree', 'ta']], 'ta' => [['b', 'tree', 'tb']], 'tb' => [['r.xml', 'blob', 'r']],
        ])));
        $refused($walk([
            'tree1' => [['a', 'tree', 'ta']], 'ta' => [['b', 'tree', 'tb']], 'tb' => [['c', 'tree', 'tc']], 'tc' => [],
        ]), 'too deep');

        // Four tree requests are made; a fifth is refused.
        $this->assertCount(0, $paths($walk([
            'tree1' => [['x', 'tree', 'tx'], ['y', 'tree', 'ty'], ['z', 'tree', 'tz']], 'tx' => [], 'ty' => [], 'tz' => [],
        ])));
        $refused($walk([
            'tree1' => [['w', 'tree', 'tw'], ['x', 'tree', 'tx'], ['y', 'tree', 'ty'], ['z', 'tree', 'tz']],
            'tw' => [], 'tx' => [], 'ty' => [], 'tz' => [],
        ]), 'too many');

        // A folder that contains one of its own ancestors is a cycle.
        $refused($walk(['tree1' => [['a', 'tree', 'ta']], 'ta' => [['loop', 'tree', 'tree1']]]), 'cycle');
        // Control: the same folder content in two places is not a cycle.
        $this->assertSame(['a/r.xml', 'b/r.xml'], $paths($walk([
            'tree1' => [['a', 'tree', 'ts'], ['b', 'tree', 'ts']], 'ts' => [['r.xml', 'blob', 'r']],
        ])));

        // Folders outside the preset paths are not requested.
        $api = $walk([
            'tree1' => [['roles', 'tree', 'troles'], ['other', 'tree', 'tother']],
            'troles' => [['x', 'tree', 'tx'], ['y', 'tree', 'ty']], 'tx' => [['p.xml', 'blob', 'p']], 'ty' => [],
        ], 'roles/x');
        $this->assertSame(['roles/x/p.xml'], $paths($api));
        $this->assertNotContains(self::GH . '/git/trees/tother', $api->requested);
        $this->assertNotContains(self::GH . '/git/trees/ty', $api->requested);
    }

    /**
     * A Git import is bounded in files, bytes per file and bytes in all, before any role is written.
     *
     * The limits are lowered by a subclass so each case sits one step over a bound, beside a control
     * inside them.
     *
     * @return void
     */
    public function test_git_import_is_bounded(): void {
        $this->github([]);
        $responses = function (array $sizes): array {
            $tree = [];
            $responses = $this->github_head();
            foreach ($sizes as $name => $size) {
                $tree[] = ['path' => "roles/{$name}.xml", 'type' => 'blob', 'sha' => $name];
                $xml = '<role><shortname>' . $name . '</shortname></role>';
                $responses[self::GH . "/contents/roles/{$name}.xml?ref=head1"] = [200, [
                    'type' => 'file', 'encoding' => 'base64',
                    'content' => base64_encode($xml . str_repeat(' ', $size - strlen($xml))),
                ]];
            }
            $responses[self::GH . '/git/trees/tree1?recursive=1'] = [200, ['tree' => $tree]];
            return $responses;
        };
        $api = fn(array $responses): github_api => new class ($responses) extends github_api {
            /** @var int Lowered file limit. */
            protected const MAX_FILES = 3;
            /** @var int Lowered per-file limit. */
            protected const MAX_FILE_BYTES = 200;
            /** @var int Lowered total limit. */
            protected const MAX_TOTAL_BYTES = 400;
            /** @var int Lowered limit of files that fail to download. */
            protected const MAX_FETCH_FAILURES = 1;
            /** @var array Requested URLs. */
            public array $requested = [];
            /** @var array Responses. */
            private array $responses;

            /**
             * Constructor.
             *
             * @param array $responses
             */
            public function __construct(array $responses) {
                $this->responses = $responses;
                parent::__construct();
            }

            /**
             * Fake transport.
             *
             * @param string $url
             * @param int $maxbytes
             * @return \stdClass
             */
            protected function http_get(string $url, int $maxbytes = 0): \stdClass {
                $this->requested[] = $url;
                [$status, $body] = $this->responses[$url] ?? [404, ['message' => 'Not Found']];
                return (object)['status' => $status, 'body' => json_encode($body), 'error' => '', 'location' => ''];
            }
        };
        $refused = function (array $sizes, string $errorcode) use ($api, $responses): github_api {
            $git = $api($responses($sizes));
            try {
                $git->get_roles();
                $this->fail("An import over a limit was read: {$errorcode}");
            } catch (provider_exception $e) {
                $this->assertSame($errorcode, $e->errorcode);
            }
            return $git;
        };

        // Four files, one over the file limit: refused before any file is downloaded.
        $git = $refused(['a' => 100, 'b' => 100, 'c' => 100, 'd' => 100], 'error:git_too_many_files');
        $this->assertCount(2, $git->requested);
        // Three files whose bytes add up to more than the total limit.
        $refused(['a' => 150, 'b' => 150, 'c' => 150], 'error:git_too_large');

        // A file over the per-file limit fails alone; the others are read.
        $roles = $api($responses(['a' => 100, 'big' => 201, 'c' => 100]))->get_roles();
        $this->assertSame([false, true, false], array_map(fn($role) => !empty($role->invalid), $roles));
        $this->assertStringContainsString('roles/big.xml', $roles[1]->fetcherror);

        // Two files that cannot be downloaded stop the run; the first one alone did not.
        $refused(['a' => 100, 'big' => 201, 'huge' => 300], 'error:git_too_many_failures');

        // Control: three files inside every limit are read.
        $roles = $api($responses(['a' => 200, 'b' => 100, 'c' => 100]))->get_roles();
        $this->assertSame(['a', 'b', 'c'], array_column(array_map(fn($role) => (array)$role, $roles), 'shortname'));
    }
}
