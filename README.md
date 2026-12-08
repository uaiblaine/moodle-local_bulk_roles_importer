# Bulk Roles Importer #

Bulk Roles Importer is a Moodle plugin that enables administrators to import and manage multiple roles in bulk using XML role presets.
Role definitions can be uploaded manually or synced automatically from a Git-based repository (e.g. GitHub, GitLab).

This plugin is ideal for Moodle sites managing many custom roles across multiple environments or needing regular synchronization
with a version-controlled repository.

### This fork ###

This repository is a fork of [AGILEDROP/moodle-local_bulk_roles_importer](https://github.com/AGILEDROP/moodle-local_bulk_roles_importer)
kept for Moodle 5.3. Its releases are named `<upstream release>+uai.<N>`. Besides the upstream
features it bounds every Git request and ZIP upload, keeps the access token on the configured
server, runs one import at a time, and keeps the name, description and archetype a preset omits
(see the changelog).

### Requirements ###
- Moodle 5.3 (`$plugin->supported = [503, 503]`)
- The PHP version Moodle 5.3 requires
- No other plugin

### Features ###
-  **Manual Import:**
Upload a single XML file or a ZIP archive containing multiple XML files with role definitions.

- **Automatic Import:**
Configure a repository (e.g. GitHub, GitLab) as the source for role XML files and define a schedule for periodic imports.
At each scheduled time, the plugin will fetch the latest role definitions and update Moodle roles accordingly.

### Manual Import

Navigate to _Site administration > Users > Permissions > Import roles from a file_ to manually upload an XML file
or a ZIP archive containing multiple XML files with Moodle role definitions. After uploading, click Import.
The plugin processes each file and shows the results. It logs and skips files that are not valid Moodle role presets.
If the upload cannot be saved, the ZIP archive cannot be extracted or the file cannot be read, an error is shown and no roles are imported.

### Automatic Import

Open _Site administration > Users > Permissions > Bulk Roles Importer settings_ and select **GitHub** or **GitLab**
under **Role import source**. The scheduled task uses the selected source.

The Git import is off until you set a **Project**: with it empty, the scheduled task **Bulk Roles Importer -
Import roles from selected source** imports nothing and logs that no repository is configured. Upgrading from an
earlier release clears a project still set to the old placeholder `moodle/template-01/roles`, and leaves the task's
schedule and enabled state as they were.

The **Auth token** is stored encrypted with the site's key (`$CFG->secretdataroot`, by default `secret/` in the
data directory) and never shown again on the settings page; on several web nodes that folder must be shared, as
for every encrypted setting. Upgrading encrypts a token saved by an earlier release.

| Setting | GitHub | GitLab |
| --- | --- | --- |
| URL | `https://api.github.com` | `https://gitlab.com` or the base URL of your GitLab instance |
| Project | `owner/repository` | `group/subgroup/project` or the numeric project ID |
| Main branch | The branch containing the presets, such as `main` | The branch containing the presets, such as `main` |
| Auth token | A fine-grained personal access token scoped to the repository with read-only **Contents** permission | A project access token with **Reporter** and `read_api`, or a personal access token with `read_api` and access to the project |

Private repositories require a token. Public repositories may work without one, subject to the provider's API limits.
[GitHub token setup](https://docs.github.com/en/authentication/keeping-your-account-and-data-secure/managing-your-personal-access-tokens)
· [GitLab project tokens](https://docs.gitlab.com/user/project/settings/project_access_tokens/)
· [GitLab token scopes](https://docs.gitlab.com/security/tokens/access_token_scopes/)

Use **Role preset paths** in the GitHub or GitLab settings to choose which presets to import.
Enter one path per line, relative to the root of the configured branch.

- `roles/moodle-5` selects all XML presets under that folder, including nested folders.
- `roles/teacher.xml` selects that file.
- An empty field imports all XML files on the branch.

If a configured path matches no XML files, the import stops and reports the unmatched paths.
Include the presets for linked roles if those roles do not already exist in Moodle.

For each file the plugin stores the last successfully applied Git blob ID, scoped to the provider,
API URL, repository, branch and file path. Unchanged files are skipped before download when their role
and linked targets still exist. Manual file uploads do not change Git revision tracking. Switching Git
sources reapplies the selected source's presets once, including when switching back to an earlier source.

A revision is stored only after the role and its allow lists are applied. If a preset references a
missing role, the importer reports its shortname and retries the referring preset after the target is available.

After upgrading from 1.0.x, the first Git import applies each selected role file once and records its blob ID
as the baseline. Existing Moodle roles with matching shortnames are updated in place.

### Who controls the roles ###

Importing a preset writes a role exactly as the file says, at the system context, built-in roles
such as `student`, `guest` and `user` (Authenticated user) included. Whoever can change the files
the import reads therefore decides what every user of the site may do:

- **File upload:** only users holding both `moodle/site:config` and `moodle/role:manage` (as core's
  role editor asks) can open the upload page and the plugin's settings.
- **Git import:** anyone who can push to the configured branch, or who holds the token, changes the
  site's roles at the next scheduled run, with no confirmation. Treat that branch like the site's
  administrator accounts: protect it, require reviews, and give the token read access only.

**Allowed roles** (in the plugin's settings) narrows what either source may write: list the
shortnames of the roles an import may create or update, and a preset for any other role is skipped
and logged. Leave the built-in roles out of the list to keep them out of the import's reach. An
allowed role is still written as its preset says, capabilities and allow lists included, so a
listed role can be given any capability or the right to assign any role. An empty list allows every
role; a list in which no entry is a valid shortname allows none.

By default a preset changes only the capabilities it names: removing a capability from a preset
does not remove it from the role; write it as `<inherit>` to remove the role's override. The
setting **Capabilities the preset omits** changes that: with **Reset to inherit**, an update also
removes the role's system-context overrides of every capability the preset's permissions section
does not name, so the role ends with exactly the preset's capabilities, as core's role editor does
when it applies a preset; an empty permissions section then removes every override, and so does
one whose capabilities this site does not define. A preset with no permissions section changes no
capability with either option. An element the
preset leaves out (name, description, archetype, context levels, an allow list) keeps the role's
current value; an empty element clears it. Name and description are cleaned as core's role form
cleans them, and an archetype Moodle does not know is ignored. A role name another role already
has is refused, as core's role form refuses it: the log names the other role and suggests a free
name, and the preset is not imported until its name is changed. The scheduled task reports such a
Git file as a failed run, so it stays visible until the branch is fixed.

### Limits ###

- Git requests go to the configured URL over https only (an `http://` URL is asked over https; any
  other scheme, credentials, a query or a fragment in the URL are refused), the server's certificate
  is verified, and a redirect is followed only within that URL's server, at most three times, so the
  token is never sent elsewhere. Each request may take 60 seconds and return 32 MB; a role file
  2 MB (GitHub's base64 answer about 2.8 MB), and a body announced as larger is not waited for.
- A self-hosted GitLab whose certificate is self-signed or issued by a private authority must be
  trusted by the web server's system certificate store (or the CA file PHP's cURL is configured
  with); until then every Git request fails with a certificate error and nothing is imported.
- A Git import reads at most 1,000 role files, each at most 2 MB, and at most 64 MB in all. More
  files than that stop the run before anything is read; a larger file is reported as failed; the
  run stops before writing any role once the files read pass 64 MB, or once more than 20 files could
  not be downloaded. Narrow "Role preset paths" to fit a larger repository.
- When GitHub's listing of a large repository is truncated, folders are listed one by one: at most
  500 listings and 64 levels deep, skipping folders outside "Role preset paths".
- An upload, a single XML file or each file inside a ZIP, may hold 2 MB per role file.
- A ZIP upload may hold 1,000 files and 64 MB of role presets, counted as they unpack; its XML
  files are read in memory and nothing is unpacked to disk. A preset with a document type
  (`<!DOCTYPE`) is not read.
- The import log writes each message on one line: text from presets, file names and provider
  answers cannot start a line of its own.
- One import runs at a time on the whole site: the upload page waits ten seconds for a running
  import, then asks to try again; the scheduled task fails and Moodle retries it.
- Two files of one import that define the same role shortname: one is applied and the other is
  reported as failed; a Git file already applied and unchanged keeps the role.

### Data the plugin keeps ###

- Table `local_bulk_roles_importer_rev`: for each Git role file, the provider, repository, branch,
  file path, the last applied blob ID and its commit time, the role it wrote and the roles its allow
  lists link to. It holds no personal data and is kept until the Git source changes, when it is
  emptied, or the plugin is uninstalled.
- Plugin settings (`local_bulk_roles_importer/*`): the import source, the allowed roles, the GitHub
  and GitLab URL, project, branch, preset paths and access token, the last import time, and the Git
  source being applied (`gitpendingsource`, `gitappliedsource`).
- Capabilities: the plugin defines none. The upload page and the settings require
  `moodle/site:config` and `moodle/role:manage`.
- External services: the GitHub or GitLab API configured in the settings, from the scheduled task
  only. Requests carry the access token and the repository, branch and file paths; no user data.

### Testing a Git import

Use a test branch with a few role presets. After saving the settings, follow **Edit schedule** to the scheduled task
and select **Run now** if available. You can also run the task from the Moodle directory that contains `admin/cli`.

```sh
php admin/cli/scheduled_task.php --execute='\local_bulk_roles_importer\task\import_roles'
```

1. Run the task and verify a created or updated role under _Site administration > Users > Permissions > Define roles_.
2. Run it again against the same branch with the same files. Successfully imported files should be counted as `unchanged`.
3. Change one test role's description in the repository, commit and push it, then run the task again. Only that role should be updated.

### Reading the import log

Check the `Created`, `updated`, `unchanged`, and `failed` counts at the end of the log. Moodle can report the
scheduled task as `Success` when it skips an invalid preset, such as a file whose root element is not `<role>`.
The log identifies the failed file while the other roles can still import. Correct the file or exclude it with
**Role preset paths**, then rerun the task. Provider and role-write errors mark the scheduled task as failed so
Moodle can retry it.

### Role presets from Moodle 4.5

When using a 4.5 role export on Moodle 5.x, update the capability names in a separate copy of the presets.

- Rename `tiny/premium:accesspremium` to `tiny/premium:use`. Keep it in the same permission element.
- Remove `mod/data:comment` and `mod/data:managecomments`. Moodle 5.0 deprecated these unused capabilities without replacements.

An import can complete with deprecation warnings. Use the Moodle 5.x copy to apply the renamed capability
under its current name, and verify the resulting permissions in Moodle.

### Example Role XML

For your convenience, an example role XML file is provided in the `/samples` directory. This sample demonstrates
a simplified role definition that includes only a few key permissions, making it easier to customize for your needs.

## Changelog ##

See [CHANGELOG.md](CHANGELOG.md) for the changes in each release.

## Installation

### Composer

The Packagist package is upstream's, not this fork's. For upstream's releases, run this command from the root of your Composer-managed Moodle project:

```bash
composer require agiledrop/moodle-local_bulk_roles_importer
```

### ZIP

Choose a release compatible with your Moodle version. Open **Site administration → Plugins → Install plugins**, upload the plugin ZIP and follow the installation prompts.

### Manual or Git installation

Extract the plugin or check out the matching release from [this fork](https://github.com/uaiblaine/moodle-local_bulk_roles_importer) into `local/bulk_roles_importer/` under Moodle's web root. If your project uses a `public/` web root, the path from the project root is `public/local/bulk_roles_importer/`. The directory should contain the plugin's `version.php`.

### Complete the installation

After installing the files with Composer, manually or with Git, open **Site administration → Notifications**. Alternatively, run the following command from the Moodle project root:

```bash
php admin/cli/upgrade.php
```

## License ##

2025 Agiledrop ltd. <developer@agiledrop.com>

This program is free software: you can redistribute it and/or modify it under
the terms of the GNU General Public License as published by the Free Software
Foundation, either version 3 of the License, or (at your option) any later
version.

This program is distributed in the hope that it will be useful, but WITHOUT ANY
WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS FOR A
PARTICULAR PURPOSE.  See the GNU General Public License for more details.

You should have received a copy of the GNU General Public License along with
this program.  If not, see <https://www.gnu.org/licenses/>.
