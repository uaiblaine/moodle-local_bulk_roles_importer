# Changelog

## Unreleased

### Security

- The upload page and the plugin's settings need `moodle/role:manage` as well as
  `moodle/site:config`, as core's role editor does.
- New setting **Allowed roles**: the shortnames an import may create or update, from a file or
  from Git; a preset for any other role is skipped and logged. Empty allows every role; a list
  with no valid shortname in it allows none.
- A preset whose role name another role already has is refused, as core's role form refuses it;
  the log names the other role and suggests a free name, on the upload page and in the scheduled
  task's output. A role name is kept on one line, so it cannot add lines to the import log.
- A Git import reads at most 1,000 role files, each at most 2 MB, and 64 MB in all; past any of
  these the run stops before writing a role (an oversize file is reported as failed).

### Added

- New setting **Capabilities the preset omits**: **Keep the role's value** (default, as before) or
  **Reset to inherit**, which makes an update remove the role's system-context overrides of the
  capabilities its preset's permissions section does not name. A preset without that section
  changes no capability either way.

## [1.1.0+uai.1] - 2026-12-08

Fork of upstream 1.1.0 (AGILEDROP `main` 18d3474) for Moodle 5.3.

### Changed

- Supports Moodle 5.3 only (`$plugin->supported = [503, 503]`, requires 5.3.0).
- CI runs the fleet's reusable workflow on Moodle 5.3, replacing upstream's matrix.
- The GitHub and GitLab URL settings are typed as URLs.
- An update keeps the name, description and archetype a preset leaves out, as core's role form
  does; before, they were emptied.
- The `role_updated` event is triggered after the whole role is saved, so it carries the new
  context levels.
- XML files inside a ZIP are found whatever the case of their extension.

### Security

- Git requests never follow a redirect to another server, so the access token stays with the
  configured one (core's `\curl` re-sent GitLab's `PRIVATE-TOKEN` header to any redirect target).
  An `http://` URL is asked over https, and each request is bounded to 60 seconds and 32 MB.
- A ZIP upload is bounded to 1,000 files and 64 MB of presets, counted from the bytes each entry
  really unpacks to (an entry's header may declare less); its XML files are read in memory and
  nothing is unpacked to disk.
- Role names and descriptions from a preset are cleaned as core's role form cleans them, and an
  archetype Moodle does not know is ignored (core's preset parser leaves all three raw).
- One import runs at a time on the site, under a core lock shared by the upload page and the
  scheduled task.
- Two files of one import that define the same role are reported; only one is applied. A Git file
  already applied and unchanged keeps the role, whatever the order of the files.
- A Git URL saved without a scheme is asked over https.

### Added

- `lang/pt_br`, `LICENSE` and `COPYING.txt`, the marketplace readiness test, and README sections on
  who controls the roles, the limits and the data the plugin keeps.

## [1.1.0] - 2026-11-17

### Added

- **Role preset paths** setting for GitHub and GitLab. Enter folders or single XML files, one per line,
  to choose which presets to import. If a configured path matches no XML files, the import stops and
  reports the unmatched paths.
- Per-file Git revision tracking in the new `local_bulk_roles_importer_rev` table. Unchanged files are
  skipped, and presets are reapplied once when switching Git sources.
- Import summary with created, updated, unchanged and failed counts. Each failure names the file,
  the role shortname and the reason, and rolled back changes are marked in the log.
- PHPUnit tests for the importer, role manager, Git providers and manual file uploads.

### Changed

- GitHub and GitLab API errors, pagination and truncated trees are handled. Provider and role write
  errors mark the scheduled task as failed so Moodle retries it.
- The last import time is kept when any role fails, so failed roles are processed again on the next run.
- Allow lists of newly created roles are linked in a second pass, so roles in the same batch can
  reference each other.
- Manual upload results are shown in the standard Moodle page layout.
- Provider labels are loaded from language strings.
- Minimum requirement raised to Moodle 4.3 (PHP 8.0 or later).

### Fixed

- Role presets are applied without relying on role editor request parameters. Role data and
  capabilities are saved in one transaction, and `inherit` removes existing capability overrides.
- Role shortnames are normalised and validated consistently.
- Omitted context levels and allow lists are preserved, and explicitly empty sections are cleared.
- Manual upload uses a separate temporary directory for each request, stops when the upload,
  ZIP extraction or file read fails, and the cancel button works when Moodle runs in a subdirectory.
- Moodle coding style, namespace placement and file headers.

### Security

- Web import log output is escaped.
- XML parsing blocks network access.
- Uploaded and extracted files are always removed after the import.

### Upgrade notes

- After upgrading from 1.0.x, the first Git import applies each selected role file once and records
  its revision as the baseline. Existing Moodle roles with matching shortnames are updated in place.
- Sites on Moodle 4.0 to 4.2 must stay on 1.0.1.

## [1.0.1] - 2025-04-17

- Previous release.
