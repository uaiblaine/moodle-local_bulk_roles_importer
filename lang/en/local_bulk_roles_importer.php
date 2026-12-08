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
 * Plugin strings are defined here.
 *
 * @package     local_bulk_roles_importer
 * @category    string
 * @copyright   Agiledrop, 2025
 * @author      Agiledrop ltd. <developer@agiledrop.com>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['error:allows_not_linked'] = 'role was created, but its allow lists were not linked: {$a}';
$string['error:archive_too_large'] = 'The ZIP file is too large to import: it may hold at most {$a->files} files and {$a->size} of role presets.';
$string['error:cannot_obtain_roles'] = 'ERROR - cannot obtain roles';
$string['error:cannot_read_file'] = 'could not read the file';
$string['error:cannot_read_upload'] = 'The uploaded file could not be read.';
$string['error:duplicate_role_name'] = 'The role name "{$a->name}" is already used by the role {$a->other}. Change the name in the preset, for example to "{$a->suggestion}", and import it again; until then this role is not imported.';
$string['error:duplicate_shortname'] = 'another file of this import defines the same role; each role must come from one file';
$string['error:extract_failed'] = 'The ZIP file could not be extracted.';
$string['error:file_failed'] = 'FAILED - {$a->file}: {$a->reason}';
$string['error:git_file_too_large'] = '{$a->path} is larger than {$a->size}, the most one role file may hold';
$string['error:git_too_large'] = 'The Git import stopped before writing any role: the role files read hold more than {$a}, the most one import may read.';
$string['error:git_too_many_failures'] = 'The Git import stopped before writing any role: more than {$a} role files could not be downloaded.';
$string['error:git_too_many_files'] = 'The Git import stopped before writing any role: {$a->count} role files matched, and one import reads at most {$a->max}. Narrow the "Role preset paths" setting.';
$string['error:import_incomplete'] = 'Git role import incomplete: {$a} role file(s) could not be fetched or applied.';
$string['error:import_running'] = 'Another role import is running. Try again when it has finished.';
$string['error:incorrect_format_file'] = 'Incorrect format in file: {$a}';
$string['error:invalid_file_format'] = 'Invalid file format. Must be an XML or a ZIP containing XML files.';
$string['error:invalid_shortname'] = 'invalid role shortname "{$a}"';
$string['error:invalid_xml'] = 'invalid XML';
$string['error:main_branch_time'] = 'ERROR - cannot obtain main branch last updated time';
$string['error:missing_allow_target'] = 'role "{$a->shortname}" referenced in {$a->section} does not exist';
$string['error:not_role_xml'] = 'not a role definition XML file';
$string['error:preset_path_invalid'] = 'Invalid role preset path "{$a}". Enter a path relative to the repository root.';
$string['error:preset_paths_unmatched'] = 'No XML role presets matched these paths on branch "{$a->branch}": {$a->paths}';
$string['error:provider_config'] = 'Git provider setting is invalid: {$a}';
$string['error:provider_redirect'] = 'Git provider request {$a->endpoint} was redirected (HTTP status {$a->status}) away from the configured URL. The redirect was not followed, so the access token stays with the configured server.';
$string['error:provider_request'] = 'Git provider request {$a->endpoint} failed with HTTP status {$a->status}: {$a->message}';
$string['error:provider_response'] = 'Git provider returned an unexpected response for {$a->endpoint}: {$a->message}';
$string['error:role_failed'] = 'FAILED - {$a->file} ({$a->shortname}): {$a->reason}';
$string['error:role_missing'] = 'role not found';
$string['error:shortname_exists'] = 'A role with shortname "{$a}" already exists';
$string['error:shortname_mismatch'] = 'The target role does not have shortname "{$a}"';
$string['error:strategy_does_not_exist'] = 'ERROR - source: {$a} does not exist';
$string['error:strategy_not_automatic'] = 'ERROR - source: {$a} is not automatic';
$string['error:unknown'] = 'Unknown error';
$string['error:unknown_file'] = 'unknown file';
$string['error:upload_failed'] = 'The uploaded file could not be saved. Please try again.';
$string['error:upload_file_too_large'] = 'The role file {$a->file} is larger than {$a->size}, the most one role file may hold. Nothing was imported.';
$string['error:upload_too_large'] = 'The uploaded file is larger than {$a}, the most one role file may hold. Nothing was imported.';

$string['form:description'] = 'Description';
$string['form:descriptiontext'] = 'You can upload either a single XML file, a ZIP file containing XML files.';
$string['form:import'] = 'Import';

$string['header:file'] = 'File';
$string['header:fileinfo'] = 'Select file from which to import roles.';
$string['header:github'] = 'Github';
$string['header:githubinfo'] = 'Enter Github info data to import roles from repository.';
$string['header:gitlab'] = 'Gitlab';
$string['header:gitlabinfo'] = 'Enter Gitlab info data to import roles from repository.';

$string['import:runsuccesslogheader'] = 'Import log';

$string['label:allowedroles'] = 'Allowed roles';
$string['label:allowedrolesdescription'] = 'Shortnames of the roles an import may create or update, one per line or separated by commas, for example editingteacher or customreviewer. A preset for any other role is skipped and the log says so. Applies to file uploads and to the Git import. Leave empty to allow every role, the core ones included.';
$string['label:filesource'] = 'Select file';
$string['label:filesource_help'] = 'Select the file with role files to import.';
$string['label:githubmain'] = 'Main branch';
$string['label:githubmain_help'] = 'Enter Github main branch name.';
$string['label:githubproject'] = 'Project';
$string['label:githubproject_help'] = 'Enter the GitHub repository as owner/repository, for example agiledrop/moodle-roles. Leave empty to keep the Git import off.';
$string['label:githubtoken'] = 'Auth token';
$string['label:githubtoken_help'] = 'Enter your GitHub personal access token. This token is required to access private repositories via the GitHub API.
You can create one by following the instructions at https://docs.github.com/en/authentication/keeping-your-account-and-data-secure/managing-your-personal-access-tokens';
$string['label:githuburl'] = 'Github URL';
$string['label:githuburl_help'] = 'The GitHub API URL: https://api.github.com, or the API URL of a GitHub Enterprise server. The access token is only sent over https and never follows a redirect to another server.';
$string['label:gitlabmain'] = 'Main branch';
$string['label:gitlabmain_help'] = 'Enter Gitlab main branch name.';
$string['label:gitlabproject'] = 'Project';
$string['label:gitlabproject_help'] = 'Enter the full GitLab project path, for example group/subgroup/project, or the numeric project ID. Leave empty to keep the Git import off.';
$string['label:gitlabtoken'] = 'Auth token';
$string['label:gitlabtoken_help'] = 'Enter your GitLab personal or project access token. This token is required to access private repositories via the GitLab API.
You can create a personal access token at https://docs.gitlab.com/user/profile/personal_access_tokens/#create-a-personal-access-token
or a project access token at https://docs.gitlab.com/user/project/settings/project_access_tokens/#create-a-project-access-token';
$string['label:gitlaburl'] = 'Gitlab URL';
$string['label:gitlaburl_help'] = 'The base URL of the GitLab instance, for example https://gitlab.com. The access token is only sent over https and never follows a redirect to another server.';
$string['label:omittedcapabilities'] = 'Capabilities the preset omits';
$string['label:omittedcapabilities_inherit'] = 'Reset to inherit';
$string['label:omittedcapabilities_keep'] = 'Keep the role\'s value';
$string['label:omittedcapabilitiesdescription'] = 'What an import does to a capability the role overrides but the preset\'s permissions section does not name, when it updates a role.

* **Keep the role\'s value**: the override stays. To remove one, list the capability as inherit in the preset\'s permissions section.
* **Reset to inherit**: the override is removed, so the role ends with exactly the capabilities the preset names, as core\'s role editor does when it applies a preset.

When to use each one:

* The presets name only the capabilities they change, and other overrides are set by hand on the site: **Keep the role\'s value**.
* The presets are exported from a reference site and are the whole definition of each role: **Reset to inherit**.

**Example**: a role allows moodle/site:viewreports and the new preset no longer names it. With **Reset to inherit** the import removes that override; with **Keep the role\'s value** the role still allows it.

A preset with no permissions section changes no capability with either option; with **Reset to inherit**, an empty permissions section removes every override. Applies to file uploads and to the Git import, and only to overrides in the system context.';
$string['label:preset_paths'] = 'Role preset paths';
$string['label:preset_paths_help'] = 'Enter one repository-relative folder or XML file path per line, for example roles/moodle-5 or roles/teacher.xml. Folder paths include subfolders. Leave empty to import all XML files on the branch.';
$string['label:rolesretrievalsource'] = 'Role import source';
$string['label:rolesretrievalsourcedescription'] = 'From which source would you like to import roles.';
$string['label:scheduledtasksettings'] = 'Edit schedule';
$string['label:scheduledtasksettingsdescription'] = 'Go to scheduled task settings.';
$string['label:taskgitlabroles'] = 'Bulk Roles Importer - Import roles from GitLab.';
$string['label:taskimportroles'] = 'Bulk Roles Importer - Import roles from selected source.';

$string['log:allows_linked'] = '[created, allow lists linked]';
$string['log:import_roles'] = 'IMPORT ROLES FROM SOURCE: {$a}';
$string['log:lastimport_kept'] = 'Some roles failed, so the last import time was not updated. Changed roles will be processed again on the next run.';
$string['log:no_repository'] = 'No Git repository is configured, so nothing was imported. Set the project in the plugin settings to import from Git.';
$string['log:role_created'] = '- {$a} [created]';
$string['log:role_not_allowed'] = '- {$a} [skipped: not in the allowed roles]';
$string['log:rolled_back'] = '[changes rolled back]';
$string['log:summary'] = 'Created: {$a->created}, updated: {$a->updated}, unchanged: {$a->unchanged}, failed: {$a->failed}';
$string['log:updated'] = '[updated]';

$string['pluginname'] = 'Bulk Roles Importer';

$string['privacy:metadata'] = 'The Bulk Roles Importer plugin does not store any personal data.';

$string['provider:file'] = 'File';
$string['provider:github'] = 'Github';
$string['provider:gitlab'] = 'Gitlab';

$string['settings:pagetitlefile'] = 'Import roles from a file';
$string['settings:pagetitlemain'] = 'Bulk roles importer settings';
