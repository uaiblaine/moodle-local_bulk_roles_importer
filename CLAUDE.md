# Claude instructions for `local_bulk_roles_importer`

This file is auto-loaded as context whenever Claude works in this plugin's
directory tree. **Fleet-wide standards live in `~/dev/CLAUDE.md`** (coding
style, CI gates, lang-string rules, the `mdl` environment, git rules) — do not
repeat them here. This file keeps only what is true for this plugin, as rules
with a one-line reason each; keep it under ~250 lines, because every session
and every subagent pays for it on every cache write. Measurements, incidents
and the long version of a gotcha go to `docs/` (export-ignored) with a pointer
from the rule.

Plugin context: a Moodle **local** plugin ("Bulk Roles Importer") that creates and updates roles
from core role preset XML files: uploaded by a site administrator (one XML or a ZIP) or synced by a
scheduled task from a GitHub or GitLab branch. It owns one table, `local_bulk_roles_importer_rev`
(the last applied Git blob of each role file), and writes core's role tables. No dependency on
other plugins. Supports Moodle **5.3 only** (`$plugin->requires = 2026100500`,
`$plugin->supported = [503, 503]`). CI is the moodle-an-hochschulen reusable workflow (through
`uaiblaine/moodle-workflows`), one job, `ci-503`, in `.github/workflows/ci.yml` — **update it when
`supported` changes**. Development happens on m503; this repo is mounted into m503, m503b and the
mini cluster at `local/bulk_roles_importer` (see `~/dev/moodle-dev/plugins.conf`).

This is a **fork** of `AGILEDROP/moodle-local_bulk_roles_importer` (remote `upstream`, branch
`main`; upstream also keeps `dev` and feature branches). Here `main` = `MOODLE_503_STABLE`. Sync
with `git merge upstream/main` in a worktree (`~/dev/wt-bulkroles-<topic>`), keeping our
`version.php` range and numbers, our `.github/workflows/ci.yml` (it replaces upstream's file of the
same name) and the fork's fixes. Keep the diff upstream-friendly: fix defects where they live,
leave upstream's structure, names, file headers and comments alone unless a comment is wrong or
fails a gate (fork-mode comment audit). Releases are named `<upstream release>+uai.<N>`;
`$plugin->version` is date-based and above upstream's. The plugin is not on the CAMP registry
(forks never are). `composer.json` is upstream's Packagist metadata: leave it.

## Agent orchestration budget (fleet rule, repeated here on purpose)

Section 6 of `~/dev/CLAUDE.md` (`moodle-dev/CLAUDE.fleet.md`) is the authority and says why.
This short copy reaches sessions that do not load that file: cloud sessions and checkouts
outside `~/dev`. Every subagent gets the model and effort of its role from its agent
definition, and none runs on the session model.

| Role | model | effort | agent |
|---|---|---|---|
| Mechanical sweeps, greps, renames, counts, log reading | `haiku` | `medium` | `fleet-sweeper` |
| Checklists against evidence (handoff counts, spec lines against a sweep log, lang lockstep) | `haiku` | `high` | `fleet-checker` |
| Readers, measurers, graders | `sonnet` | `medium` | `fleet-reader` |
| Refuters and verifiers of a blocking finding | `sonnet` | `high` | `fleet-verifier` |
| Well-scoped implementation (established cause, settled design, written recipe) | `sonnet` | `medium` | `fleet-fixer` |
| Non-trivial implementation (open design, several files, long tasks) | `opus` | `medium`, `high` for tier 3 | `fleet-implementer` |
| Consolidators, critics, estimators, ADR and documentation drafters | `opus` | `medium` | `fleet-synthesist` |

- Launch the `Agent` tool with `subagent_type: "fleet-*"`; the definition carries the role's
  model and effort (`mdl claude-setup` installs them). Where they are not installed, pass
  `model` and `effort`. Aliases only; never `fable`; raise an implementer to `high` for a tier-3
  change (SQL, upgrade steps, privacy, web services, authentication, capabilities, file serving),
  to `xhigh` only for a long-horizon task whose prompt says why; never `xhigh`/`max` on Sonnet or
  Haiku.
- No long command inside a subagent: `mdl ci --matrix`, `mdl mutate` and Behat run from the
  main session in a background Bash command; a subagent runs the fast gate its prompt names and
  reports the command with its counts.
- Workflows only on the user's opt-in, every `agent()` with `agentType: 'fleet-*'`, under 10
  agents. Advisor off by default.
- Check once, in proportion: the tests of what you changed once, the tier's gate once on the
  final head, no benchmark or re-run of a passing test unless asked. Checks a rule requires
  (refusal tests, mutation sweep) stay, and a tier-3 change or a bug that is hard to reproduce
  gets as much checking as it needs.
- Do what was asked; list other work worth doing at the end and leave it alone. The same defect
  at a sibling is part of the fix.
- Think independently: another agent's finding or objection is a claim to check against the
  source, not an order, and only the owner authorises a commit, a push or a merge.

## Commands

```sh
mdl ci moodle-local_bulk_roles_importer --matrix                 # tier-3 gate (5.3 x PHP x DB)
mdl ci moodle-local_bulk_roles_importer --branch MOODLE_503_STABLE --php 8.4 --only phpcs,phpdoc
mdl phpunit m503 local_bulk_roles_importer                       # targeted tests
mdl mutate moodle-local_bulk_roles_importer mutations/gates.conf --fast   # guards (both DB families)
docker exec -u www-data m503-webserver-1 php public/admin/cli/scheduled_task.php \
    --execute='\local_bulk_roles_importer\task\import_roles'      # one Git import
```

In a Claude Code cloud session none of `mdl`, the stacks or `~/dev/CLAUDE.md` exist. The cloud
environment's setup script (`moodle-dev/cloud/setup.sh`) installs `moodle-plugin-ci` and the `mpci`
runner instead: `mpci` runs every gate on the highest branch in `ci.yml`, `mpci --branch <branch>`
another one, `mpci --reuse --only phpunit --filter <test>` iterates. It cannot run Behat, PHP 8.4 or
MariaDB, so the owner runs the gate the change's tier asks (fleet `CLAUDE.md` section 4; the
matrix for a tier-3 change) before merging: push a branch, open the pull request, leave the merge
to them. If `which mpci` prints nothing, the session was resumed on a container that skipped the
setup script: attach `moodle-dev` and run `bash cloud/setup.sh` from it. See
`moodle-dev/cloud/README.md`.

## Code layout

```
import_from_file.php                   upload page (local\access): XML or ZIP -> roles_importer('web')
classes/local/access.php               who may manage imports: site:config AND role:manage (page and settings)
classes/roles_importer.php             the import: lock, two passes (create, then update/link), log, counts
classes/task/import_roles.php          scheduled task (04:00): the configured Git source
classes/local/util/role_manager.php    writes a parsed preset into core's role tables, in a transaction
classes/local/util/gitprovider_api.php Git transport (redirects, limits), file selection, get_roles()
classes/local/util/github_api.php, gitlab_api.php   provider endpoints
classes/local/util/revision_store.php  table local_bulk_roles_importer_rev: applied blob per file
classes/local/util/file_roles_importer_strategy.php ZIP/XML upload, archive limits
settings.php, settings/                admin settings (Users > Permissions)
```

## Architecture gotchas

- **Every import holds the core lock `local_bulk_roles_importer/import`** (`roles_importer::import_roles()`):
  the upload page and the task are two doors to the same role and revision writes, on any node.
  A new door calls `import_roles()`, never `run_import()`.
- **Core's `core_role_preset::parse_preset()` returns name, description and archetype raw** (its
  `isset($value)` guards test an unset variable). `role_manager::parse_and_validate_preset()` cleans
  them; an omitted element is `null` and keeps the role's value, as core's
  `define_role_table_advanced::force_preset()` does.
- **The Git transport never lets `\curl` follow a redirect**: core strips only `Authorization:` on a
  host change, and GitLab's token header is `PRIVATE-TOKEN`. `gitprovider_api::request()` follows
  redirects itself within the configured origin.
- **The Git repository is a site-administrator-equivalent trust root** (README "Who controls the
  roles"). The "Allowed roles" setting (`roles_importer::read_allowed_roles()`) narrows which roles
  either source writes; an allowed role is still written as its file says.
- **A role name another role has is refused before any write** (`role_manager::require_free_role_name()`),
  mirroring core's role form check; a Git file refused for it counts as a failed run on purpose.
- **Resetting omitted capabilities needs the section, not the array**: `parse_preset()` returns
  `permissions => []` for an empty section and for none, so `role_manager::has_permissions_section()`
  finds `/role/permissions` the way core's parser does; no section, no reset. Only updates reset:
  `create_role()` writes no override.
- **Git import bounds** (`gitprovider_api::MAX_FILES`, `MAX_FILE_BYTES`, `MAX_TOTAL_BYTES`) match the
  ZIP upload's; the count and the total throw out of `get_roles()` before the importer writes, an
  oversize file is a per-file `fetcherror`. Tests shrink them in an anonymous subclass.
- **Core's `\curl` does not verify TLS peers unless asked** (`resetopt()` sets `CURLOPT_SSL_VERIFYPEER`
  to 0): `gitprovider_api::curl_options()` sets it; any new outbound request goes through `request()`.
- **Tokens are `admin_setting_encryptedpassword`**: read them through `gitprovider_api::read_token()`,
  which fails closed on a value it cannot decrypt; `local\settings_migration` encrypts old clear ones.
- **An empty project is "Git import off"**: no code default names a repository (the old placeholder was
  someone else's namespace), and the task logs and returns.
- **`walk_tree()` detects cycles on the ancestor chain, not with a global visited set**: Git stores an
  identical folder once, so the same tree id in two places is legitimate.
- **Every door asks `local\access`**: a new page or settings page calls it (pinned by
  `tests/local/access_test.php`).

## Testing notes

- Tests live in `tests/` root as upstream keeps them; the provider tests fake `http_get()`.
- Lock contention is staged with `tests/fixtures/refusing_lock_factory.php` through `$CFG->lock_factory`.
- Mutation gates: `mutations/gates.conf`.

## When in doubt

Follow the patterns in existing files. The codebase is internally
consistent — if a new file feels like it matches no existing shape,
re-examine the approach.
