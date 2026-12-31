# Evolution CMS — Agent Guide

Evolution CMS is a community-maintained fork of MODX Evolution, rebuilt on Laravel 13 components.
It is a PHP CMS and application framework with a tree-based document/resource model,
a template variable (TV) system, plugins, snippets, chunks, and a modular extras ecosystem.

**PHP requirement:** >= 8.4.1 (8.5 and 8.6 supported) · **License:** GPL-3.0-or-later

---

## Repository Layout

```
/                        ← web root (Apache/Nginx document root)
├── index.php            ← front-end entry point
├── manager/             ← admin panel entry point (manager/index.php)
├── assets/              ← public uploads, cache, plugins, snippets, templates
│   ├── cache/           ← compiled template/TV cache (git-ignored)
│   ├── files/           ← user-uploaded files
│   ├── images/          ← user-uploaded images
│   ├── plugins/         ← installed plugin JS/CSS assets
│   └── templates/       ← front-end HTML templates
├── themes/              ← manager UI themes (default: demo)
├── views/               ← Blade layouts for the manager UI
├── core/                ← CMS core (NOT web-accessible; block in nginx/Apache)
│   ├── artisan          ← CLI entry point: php core/artisan <command>
│   ├── bootstrap.php    ← application bootstrap
│   ├── composer.json    ← core dependencies (Laravel 13, Pest, etc.)
│   ├── config/          ← Laravel-style config files
│   ├── custom/          ← LOCAL OVERRIDES — copy examples here, never edit originals
│   │   ├── composer.json.example  → custom/composer.json (add extra packages)
│   │   ├── define.php.example     → custom/define.php   (constants override)
│   │   ├── routes.php.example     → custom/routes.php   (add Laravel routes)
│   │   └── config/                → override any core config key per-subdirectory
│   ├── database/
│   │   ├── migrations/  ← Eloquent migrations (single consolidated migration)
│   │   └── seeders/
│   ├── includes/        ← files loaded by path (constants, worker runtime, two_factor methods)
│   ├── functions/       ← autoloaded global helpers (helper.php, nodes.php, etc.)
│   ├── lang/            ← locale files (en, ru, de, fr, …)
│   ├── modifiers/       ← output modifier include files (mdf_*.inc.php)
│   ├── src/             ← PSR-4 namespace EvolutionCMS\
│   │   ├── Console/     ← Artisan commands
│   │   ├── Controllers/ ← manager action controllers
│   │   ├── Extensions/  ← Router, Collection extensions
│   │   ├── Facades/
│   │   ├── Legacy/      ← legacy shim classes (Cache, ManagerApi, Modifiers…)
│   │   ├── Middleware/
│   │   ├── Models/      ← Eloquent models (SiteContent, SiteTemplate, SitePlugin…)
│   │   ├── Providers/   ← ~30 Laravel service providers
│   │   ├── Services/    ← thin service layer (AuthServices, ConfigService…)
│   │   └── Support/
│   ├── storage/         ← Laravel storage (logs, cache, compiled views)
│   └── tests/           ← Pest test suite
│       ├── Feature/     ← feature/integration tests
│       └── Unit/        ← unit tests (Console/, CoreTest.php)
├── composer.json        ← root composer (thin; delegates to core/)
├── phpstan.neon         ← static analysis config (level 0, excludes Legacy/)
└── publiccode.yml       ← structured information about version and project
```

---

## Commit Message Convention

All commits in this project use a bracketed prefix:

```
type(scope): short description (#issue)
```

Allowed lowercase types:
- `add` — net-new file, feature, surface, contract, rule, or generated capability
- `feat` — net-new user-facing feature or capability where feature wording is clearest
- `fix` — bug fix or defect repair
- `upd` — update to existing behavior, content, generated output, or workflow
- `ref` — refactor or restructure without changing intended product meaning
- `del` — explicit removal of obsolete code, docs, links, generated files, or flows

Examples:
- `add(ex42): add feed source worker (#69)`
- `ref(source): split API source transport (#69)`
- `fix(ex42): repair source run diagnostics`

Use a short concrete scope, write the description in English, do not add a final period,
and append `(#issue)` only when the commit is tied to an issue.

---

## Branching

- **`3.5.x`** — main stable branch; open PRs against this branch
- Feature/fix branches are named descriptively: `fix-rich-text-selection-when-editor-disabled`
- Do not push directly to `3.5.x`; always open a PR

---

## Local Environment (Docker)

To run the checkout as a site, use the development environment in `.github/docker/dev`
through `.github/docker/evo-docker`; do not write a compose file of your own. It mounts the repository
into the PHP + Apache runtime the CI uses, with MySQL (default), MariaDB or PostgreSQL, and runs
the site as the owner of the checkout:

```bash
.github/docker/evo-docker up          # build (--pull) and start, waits until healthy
.github/docker/evo-docker install     # composer install + CLI installer; prints the manager login
.github/docker/evo-docker test        # Pest; also artisan, composer, analyze, shell, db, down [-v]
```

The commands need no terminal. `ghcr.io/evolution-cms/evolution:<branch>` is a pre-installed
SQLite demo for trying a build, not for development. Both are described in
[`.github/docker/README.md`](.github/docker/README.md).

---

## Running the Test Suite

Tests use [Pest](https://pestphp.com/) and live in `core/tests/`.

```bash
# From the core/ directory:
composer test

# Or directly:
cd core && vendor/bin/pest
```

PHPUnit sources cover: `factory/`, `functions/`, `includes/`, `modifiers/`, `src/`.

The SQLite test database is `core/database/evo-test.sqlite`.

---

## Static Analysis

```bash
# From the repository root:
composer analyze
# Equivalent: php -d xdebug.mode=off vendor/bin/phpstan --memory-limit=512M

# Scope: core/src/ (Legacy/ is excluded)
# Level: 0 (introductory — PRs should not increase error count)
```

---

## Artisan CLI

The CMS uses a subset of Laravel's Artisan. The entry point is `core/artisan`.

```bash
php core/artisan list                    # list all commands
php core/artisan cache:clear-full        # clear all caches
php core/artisan make:site update        # update site files and run pending migrations / updates
php core/artisan package:extras          # manage extras/packages
php core/artisan deprecated:list         # list deprecated code by semver
php core/artisan translations:sync       # sync translation files
php core/artisan doc:list                # list content documents
php core/artisan route:list              # list registered routes
php core/artisan tpl:list                # list registered templates
php core/artisan tv:list                 # list registered TVs
```

When a site was installed from a branch/ref that ends with `.x`, web and CLI site updates
must target the same `.x` branch/ref unless the operator explicitly selects another target.
Update migrations, seeders, and data fixes must be trackable or idempotent so repeated
`make:site update` runs do not break already-updated installations.

`core/.install` holds the time of the last install or update (`EVO_INSTALL_TIME`): both installers and, as its last
step, `make:site` write it. A manager session from before it ends on its next GET (`ManagerTheme::isAuthManager()`),
except the one that started a live update (`updaterKeepSessionOfUpdate()` in the updater plugin).

Once the new files and vendor are in place, `make:site update` hands the rest to the new code, `make:site finish`
(`finishWithNewCode()`). The child prints `FINISH_MARKER` before its first step, at quiet verbosity, and starts without
the parent's `SHELL_VERBOSITY` (a `schedule:run -q` worker passes -1 to every process it starts). The parent then tells
from the marker and the exit code how far the finish got (`finishFailure()`): no marker, no step ran; the marker and a
failing exit code, the steps up to the last one shown. The finish of 3.5.10 - 3.5.12 and of earlier 3.6.x builds
printed nothing under `-q`: it ran every step and exited 0, or stopped at a failing one, and the update was reported
as failed either way. An `install/` folder still in place and a `core/.install` older than the update show that it
stopped; `make:site finish` can be run again.

The installer and artisan record migrations in one log, `migrations`
(`EvolutionCMS\Support\MigrationRepository`). Batch 0 is the installer's baseline: what the
installer runs, and the rows of `migrations_install`, the installer log up to 3.5.9, which the
first use of the log copies over before `2026_11_23_000000_drop_migrations_install_table` drops
that table. Rollback and reset never undo batch 0. Do not write to `migrations_install`.

Switching lines is one explicit ref away, in either direction (`make:site update 3.5.x`,
`make:site update 3.5.8`, or a fork as `make:site update https://github.com/<owner>/<repo>/tree/<ref>`).
After a non-release or fork update, `make:site` notes `ref` / `repository` / `commit` (the archive's
commit, from the zip comment GitHub writes) in `core/factory/version.php`; the manager update widget
(`assets/plugins/updater`) reads them to offer the branch again once its head moves;
an update without a version follows that note, and never moves a site back to an older release on
its own. Keep it there: every way of replacing the code also replaces that file, so an overlay of a
release clears the note. Do not rely on `install/` for anything a switch needs: it is deleted after
installation, and a site moved by git, Composer or an older updater never runs it. The one exception is
`install/stubs/seeds/update/00_finish_with_new_code.php`: `make:site` of 3.5.7 - 3.5.9 loads that folder of
its archive in the old process, and this file, which must stay first there, hands the rest of the update to
`make:site finish` before any query runs. Compiled Blade
views are keyed on the template file time (`EvolutionCMS\Extensions\BladeCompiler`) for that reason,
and packages of `core/custom/composer.json` are restored by `make:site`, the CLI updater and the web
installer (`restoreCustomComposerPackages()`) through `EvolutionCMS\Services\CustomComposerPackages`,
under one policy. Do not add a restore path that skips it:

- Versions: what the site ran (`previousVersions()`: the lock while it still lists them, else
  `core/custom/composer.installed.json`, written by every restore and by `package:installrequire`),
  pinned by `pins()`; a package the release ships or the core requires keeps the release's version.
  A branch from git or hg is pinned at its commit (`dev-main#<commit>`). A branch without a source keeps
  the dist reference Composer prints for it (`dev-main <reference>`, a path repository's hash or HEAD), to
  compare only: `composerVersion()` drops it before anything reaches Composer. A branch whose reference is
  not known on both sides counts as a change, so it needs consent.
- Arguments: `updateArguments()`, `--with-dependencies` (`--minimal-changes` from Composer 2.7), never
  `--with-all-dependencies`, which moves the core's own packages too. The one exception is an install an
  administrator allowed it for, see *Consent for a refused install*.
- `plan()` dry run first (`planInstall()`, a `composer install --dry-run`, when nothing needs restoring:
  the merged requirements must still fit the lock). Any change beyond installing those versions needs
  consent (`make:site --update-custom-packages`, `cli-install.php --updateCustomPackages=y`, or in the
  manager, see *Consent for a refused site update*). `make:site`
  runs it against the unpacked archive before `moveFiles()` (`preflightComposer()`), so a refusal changes
  nothing. An archive without `core/vendor` temporarily sets `config.vendor-dir` in its own `composer.json`
  to the site's vendor: without the merge plugin the dry run never reads `custom/composer.json` and agrees
  to anything. Do not use `COMPOSER_VENDOR_DIR` for this: it also redirects the global project's vendor,
  making the site's plugins subject to global `allow-plugins`. Restore the archive manifest after every
  dry run, including failures, before `moveFiles()`. The staged `custom/composer.json` is rebased (`rebasedCustomComposerJson()`: the merge plugin
  prefixes `custom/` to path repositories and to `extra.merge-plugin.include` / `require`, a list or a
  single path) and removed again before `moveFiles()`, which
  would otherwise lay it over the site's own.
- What `plan()` accepts is resolved once: `resolve()` writes the lock in the unpacked core (`composer update --no-install`),
  asks consent again of the changes that run really made, and turns the rebased local paths in the lock back.
  `moveFiles()` lays that lock over the site and `installComposerDependencies()` only runs `composer install`; a lock with
  another hash (`assertResolvedLock()`, before and after the install) rolls the update back. Never run `composer update` in
  `make:site` after `moveFiles()`: it could apply changes nobody was shown.
- `make:site` scopes Composer authentication through `ComposerEnvironment`: keep the normal
  Composer home (explicit, user/XDG or Windows), with `core/composer` only as the no-home fallback.
  Its legacy auth file supplies fallback credentials; normal global config/auth, `core/auth.json`,
  then `COMPOSER_AUTH` take precedence. Preflight and restore inherit the same environment;
  never copy credentials into the archive or shell arguments, and restore the caller's environment.
- The merge plugin runs with `"replace": true`: a custom constraint replaces the core's own, so a
  custom requirement on a core package is checked against the lock like any other (`pins()`).
- A restore that fails leaves the installers' update incomplete: the CLI exits with 1 and keeps `install/`,
  the web installer counts an error. Both restore after the core migrations.

Never let the Composer of `core/vendor` replace its own packages: it loads its classes from the directory
it rewrites, and an update that replaces one of them (`symfony/finder`, `symfony/console`...) stops it
halfway with those packages deleted. Prefer a standalone Composer. Whether a command runs the vendor copy
is asked of the command (`isBundledComposer()`: `COMPOSER_BINARY`, the `PATH`, links and wrapper scripts
are resolved), never of the way it was found; `plan()` and `planInstall()` refuse changes to
`composerRuntimePackages()` for it, and `make:site` asks them on every update that runs it, custom
packages or not (an update package's `vendor/` may differ from its lock: 3.5.8's does).
Without a standalone Composer (`COMPOSER_BINARY`, the `PATH`, the usual install paths), `make:site`,
`package:installrequire` and the web installer run that copy through PHP
(`RunsComposerShell::bundledComposerCommand()`: an update package drops its executable bit), and `make:site`
counts it as the vendor copy whatever the PHP binary is called (`runsBundledComposer()`). With no Composer at
all `make:site` refuses before `moveFiles()`. An explicit `COMPOSER_BINARY` or `COMPOSER_BIN` takes
precedence and an unusable override stops the update. For standalone Composer with no custom packages,
`make:site` checks `composer --version` before `moveFiles()`. A dry run that cannot start Composer
(exit 126 / 127) reports that failure directly.

### Migrations on MySQL: MyISAM and older charsets

MyISAM is a supported engine, not a legacy one: the installers write it into the connection config for
servers older than MySQL 5.7.6, and sites keep it, often with `charset` `utf8` (utf8mb3) and
`engine` `MyISAM` in `core/config/database/connections/default.php`. A migration has to get through
such a site as it is. Never make an update depend on converting tables to InnoDB or utf8mb4.

- An index key on MyISAM holds at most 1000 bytes (InnoDB with the DYNAMIC row format: 3072). A
  utf8mb4 character counts 4 bytes, utf8mb3 3: a utf8mb4 `VARCHAR(255)` (1020) cannot be indexed on
  MyISAM, and a unique `(INT, VARCHAR)` fits up to `VARCHAR(249)`. Size an indexed string column for the
  engine and charset the table really gets (`core/includes/file_groups_schema.php`: `newTableEngine()`,
  `newTableCharset()`, `fittingLength()`), never a prefix on a unique key.
- Change only what the migration is for. Reaching a collation through `CHARACTER SET utf8mb4` converts
  the column too and widens its keys (error 1071 in `2026_10_11_000000_make_file_groups_file_case_sensitive`
  up to 3.5.12). Read charset, collation and length from `information_schema` and keep them; take
  collation names from `information_schema.COLLATIONS` (`utf8_bin` on MySQL 5.7, `utf8mb3_bin` on 8.0),
  and expect a config that says `utf8` where MySQL 8.0.30+ lists only `utf8mb3`.
- A `Schema::create()` that fails after the table exists leaves it behind without its indexes, and the
  next run skips a create guarded by `hasTable()`. Make sure the create cannot fail on a supported
  configuration; where one already did, ship an idempotent repair
  (`2026_12_05_000000_restore_file_groups_indexes`).
- The installer runs `install/stubs/migrations`, artisan `core/database/migrations`: a migration in both
  changes in both. A migration loads shared code by path (`require EVO_CORE_PATH . 'includes/...'`), not
  through a new class: the web installer migrates before it rebuilds the authoritative classmap.
- Pest runs on SQLite and never meets these limits. The `install` job of `ci.yml` installs on MySQL with
  MyISAM as well (`EVO_DB_ENGINE`), and `upgrade.yml` upgrades a site turned MyISAM / utf8mb3
  (`EVO_DB_LEGACY=myisam`, nightly and on demand); check a migration with MySQL DDL against both.

### Installing Evolution CMS packages

Install Composer packages from the `core/` directory through the Evolution CMS package installer:

```bash
cd core
php artisan package:installrequire vendor/package "*"
```

Do not use `composer require` directly and do not manually add packages to the root
`composer.json`. The Artisan command registers the dependency in `core/custom/composer.json` and
runs Composer in the correct Evolution CMS context.

After installation, run `vendor:publish` only when the package documents a provider or publish tag,
then apply package migrations when required:

```bash
php artisan vendor:publish --provider="Vendor\\Package\\PackageServiceProvider"
php artisan migrate
```

### Classmap-authoritative autoloader

`core/composer.json` sets `config.classmap-authoritative`, so every `composer install`, `update`,
`dump-autoload` (and `composer optimize`, which installs without dev packages in one step) writes an
autoloader that never looks for a class outside `vendor/composer/autoload_classmap.php`. Whatever puts new
PHP classes on a site must rebuild it after the files are in place: Composer and the package commands do,
`make:site` does after `moveFiles()`, and so does the web installer after an update through the manager's
updater (`installerInstallComposerDependencies()`, after the custom packages), with the same
`CustomComposerPackages::INSTALL_ARGUMENTS` / `DUMP_AUTOLOAD_ARGUMENTS`; a failure leaves the update incomplete. A class copied in by hand, git or FTP (`core/src`,
`core/custom/packages/*/src`, a package under `vendor/`) does not exist until `composer dump-autoload`.
Do not register namespaces on the Composer loader at runtime: an authoritative loader ignores them.
`tests/` stays out of the classmap; `tests/Pest.php` loads the `Tests\` classes itself, and a script a test
runs in its own process requires the ones it uses.

A folder a package publishes into (`assets/plugins/<name>`, `assets/modules/<name>`, `assets/snippets/<name>`,
as its provider's `publishes()` declares) is rebuilt from `core/vendor` and stays out of the site's repository:
every artisan run gives it a `.gitignore` of `*` when it has none (`EvolutionCMS\Support\PackageAssetFolders`,
called from `EvolutionCMS\Console` once all providers have booted). Declare such assets through `publishes()`,
even when the package also copies them itself while it boots.

#### Consent for a refused install

When Composer refuses an install, `package:installrequire` looks for a remedy with dry runs (`findRemedy()`,
`EvolutionCMS\Support\ComposerRemedy`): `--replace=<package>` removes a conflicting package of
`custom/composer.json` in the same update (offered only when no version of it can stay), and
`--with-all-dependencies` is offered only when Composer asks for it. The task fails as
`COMPOSER_CONSENT_REQUIRED` and the Extras dialog shows what would change.

- Never apply a remedy without that consent. A retry names the failed task only (`retry_task_id`); what it allows is
  read from the result that task stored, never from the request.
- `--replace` removes the Composer requirement, never settings, tables or files of the package.
- Neither may change `composerRuntimePackages()` when the Composer of `core/vendor` runs the update.

Tests: `core/tests/Unit/Console/PackageRequireRemedyTest.php`, `core/tests/Unit/SystemTasks/SystemTaskServiceTest.php`.

#### Consent for a refused site update

A site update from the manager whose dry run shows other package changes fails with the same `COMPOSER_CONSENT_REQUIRED`:
`make:site --report-remedy` prints the changes for the task (`ComposerRemedy::forSiteUpdate()`), and the update window
lists them under *Allow and update*. The retry (`createSiteUpdateRetryTask()`, super administrators only) names the failed
task and passes `make:site --accept-package-changes=<key>`, where the key (`CustomComposerPackages::changesKey()`) stands for
that list: when the update comes to other changes by then, it stops again with the new list. Never pass
`--update-custom-packages`, which allows any change, from the manager. Changes the Composer of `core/vendor` could not make
are refused without an offer.

---

## Customisation Points (core/custom/)

`core/custom/` is the sanctioned location for all site-specific overrides. Core files must **never** be edited directly.

| File to create | Copy from | Purpose |
|---|---|---|
| `core/custom/define.php` | `define.php.example` | Override CMS constants (paths, session config, etc.) |
| `core/custom/routes.php` | `routes.php.example` | Register Laravel routes; use `Route::fallbackToParser()` to preserve CMS routing |
| `core/custom/composer.json` | `composer.json.example` | Add extra Composer packages (namespace: `EvolutionCMS\Custom\`) |
| `core/custom/config/cms/settings.php` | `config/cms/settings.php.example` | Override CMS settings |
| `core/custom/config/app/providers.php` | — | Register additional service providers |
| `core/custom/config/database/connections/` | — | Add database connections |

The merge-plugin in `core/composer.json` automatically includes `core/custom/composer.json`.

---

## Key Namespaces and Extension Points

| Namespace | Location | Purpose |
|---|---|---|
| `EvolutionCMS\` | `core/src/` | Core CMS classes |
| `EvolutionCMS\Custom\` | `core/custom/src/` | Project-specific extensions |
| `EvolutionCMS\Models\` | `core/src/Models/` | Eloquent models |
| `Database\Seeders\` | `core/database/seeders/` | Database seeders |
| `Tests\` | `core/tests/` | Test classes |

### Important Models

- `SiteContent` — resources/documents (the page tree)
- `SiteTemplate` — templates
- `SitePlugin` — plugins (event-driven PHP)
- `SiteSnippet` — snippets (callable PHP fragments)
- `SiteHtmlsnippet` — chunks (reusable HTML)
- `SiteTmplvar` / `SiteTmplvarContentvalues` — template variables (TVs)
- `User` / `UserAttribute` — manager users
- `Category` — categorisation for all element types

Core models extend `BaseModel`, not Eloquent's `Model`: it skips the reflection Laravel 13 spends on every boot and
instance when a class has no PHP attributes, and gives the result Eloquent would (`tests/Unit/Models/BaseModelTest.php`).
A hot read that needs no model goes through `BaseModel::plainQuery()`, because the first use of a model class in a request
costs about as much as a query. Global scopes registered on the class still apply to it, after the read's own
columns, joins and conditions, as `toBase()` applied them.

### Service Providers

There are ~30 service providers in `core/src/Providers/`. Notable ones:

- `RoutingServiceProvider` — registers the CMS front-end parser as a route fallback
- `TemplateProcessorServiceProvider` — registers the template tag parser
- `ManagerThemeServiceProvider` — manager UI
- `TracyServiceProvider` — Tracy debug bar integration
- `ModifiersServiceProvider` — output modifiers

A bundled package that serves the manager (EvoUI with Livewire, dTui editor, dDocs, sGallery, sTask) is
declared in `app.on_demand_providers` (`core/config/app.php`) next to its `app.providers` entry: a frontend
request registers it only on its `services` (facade accessors), a class of its namespace or its `events`
(`EvolutionCMS\Support\OnDemandProviders`); a request to any declared route `paths` registers all of them,
because their manager pages need EvoUI and Livewire booted before routing. Manager, console, installer and kept
worker applications register everything. Booting such packages on every page cost the 3.6 frontend about 17 ms, so
declare a new one there too. Test: `core/tests/Unit/OnDemandProvidersTest.php`.

---

## CMS Concepts for Agents

- **Resources/Documents** — tree-based pages; each has a template, TVs, and content
- **Chunks** — reusable HTML fragments called with `{{ChunkName}}`
- **Snippets** — PHP code blocks called with `[[SnippetName? &param=`value-one`; &param2=`value-two`]]`
- **Plugins** — PHP code triggered by system events (OnPageNotFound, OnLoadWebDocument, etc.)
- **Template Variables (TVs)** — custom fields attached to templates `[*tvName*]`
- **Output Modifiers** — pipe-chained filters on tag output: `[*field*:modifier]`
- **Templates** — whole page HTML with chunks, snippets, TVs

---

### Blade Directives

Application developers can use these directives in Blade views instead of duplicating their underlying CMS logic:

| Directive | Purpose |
|---|---|
| `@evoConfig('key')` | Output an Evolution CMS configuration value |
| `@makeUrl($id)` | Build a CMS URL for a resource identifier |
| `@revision('path/to/file.css')` | Build a public static-file URL with an mtime-based cache revision |
| `@evoParser($value)` | Process Evolution CMS parser tags in a value |
| `@evoRole('role')` / `@evoElseRole('role')` / `@evoEndRole` | Conditionally render content for a manager role |
| `@auth` / `@guest` | Conditionally render content for authenticated or guest users |
| `@lang('key')` | Output a localized translation string |

Blade also provides its standard Laravel syntax. The most commonly used directives are:

| Group | Directives |
|---|---|
| Layouts | `@extends`, `@section`, `@yield`, `@include`, `@component`, `@slot`, `@push`, `@stack` |
| Conditions | `@if`, `@elseif`, `@else`, `@unless`, `@isset`, `@empty`, `@switch`, `@case`, `@default` |
| Loops | `@for`, `@foreach`, `@forelse`, `@while`, `@break`, `@continue` |
| Forms and security | `@csrf`, `@method`, `@error` |
| PHP and escaping | `{{ $value }}`, `{!! $html !!}`, `@php`, `@verbatim` |

### Escaping rules for manager views

`{!! !!}` disables escaping for the whole expression and is the usual cause of stored XSS in the
manager. Prefer these, in this order:

| Situation | Use |
|---|---|
| Plain text, attribute values, CSS class lists | `{{ $value }}` |
| Anything inside a `<script>` element or an inline event handler | `@js($value)` (or `js_json()` for a raw JSON island) |
| Stored short text rendered in a cell or label (element descriptions, captions) | `{{ sanitize_inline_html($value) }}` |
| Stored rich markup that must keep looking the way it does (Event Log reports) | `{{ sanitize_rich_html($value) }}` |
| Stored text that the CMS parser runs over afterwards (`ManagerTheme::makeTemplate()` placeholders such as dashboard widgets, theme snippet output) | `escape_html_and_tags($value)` - `e()` alone leaves `[[snippet]]`, `{{chunk}}` and `[(setting)]` to run in the viewer's request |
| Theme icons | `{{ icon_html($_style['icon_x']) }}` / `icon_markup()` for string concatenation |
| Theme style blocks and lexicon entries that ship their own markup | `{{ ManagerTheme::styleHtml('key') }}` / `{{ ManagerTheme::lexiconHtml('key', [...]) }}` |
| Markup a PHP producer builds itself | return `Illuminate\Support\HtmlString` and print it with `{{ }}` |

`{{ }}` compiles to `e()`, which leaves `Htmlable` values untouched - so a producer that returns
`HtmlString` is printed verbatim and is never encoded twice. Reach for `{!! !!}` only for output
that is HTML by contract and outside the CMS's control (plugin event results, `phpinfo()`,
registered client scripts).

### CSRF rules for manager actions

Manager routes run through `EvolutionCMS\Middleware\VerifyCsrfToken` (registered in the `mgr`
group in `core/config/app.php`). It **fails closed**: once a manager session exists, every
non-GET request must present a `_token` that matches `$_SESSION['_token']`, or it is rejected
with 403. Adding a state-changing entry point without a token does not degrade quietly — it
breaks.

When you add or change a manager action, work through this:

| If you are adding… | You must |
|---|---|
| A form that changes anything | Emit `@csrf` (Blade) or `<?= csrf_field() ?>` (legacy `.php` / `.phtml`) inside the `<form>` |
| JS that posts to `index.php` | Send `_token` in the body, or set the `X-CSRF-TOKEN` header. Read it from `<meta name="csrf-token">` (in `manager/views/partials/header.blade.php`) or from a form field on the page |
| An action that changes state and reads `$_GET` or `$_REQUEST` | Add its action id to `VerifyCsrfToken::MUTATING_GET_ACTIONS`, **and** append `&_token=` to every link that triggers it |
| A page that renders on plain GET but changes state once a query parameter is present (`?action=delete`, `?op=add`) | Add `action id => parameter` to `VerifyCsrfToken::MUTATING_GET_PARAMETERS` instead, so navigation to the page still works, **and** append `&_token=` to the links that carry the parameter |
| Code that walks the whole `$_POST` body | Skip the `_token` key, or it will be saved as data |

Two traps worth stating outright, because both have already caused bugs here:

- **Page controllers count, not just processors.** An action id can map straight to a class in
  `ManagerTheme::$actions` with no file under `manager/processors/`. Auditing only the processor
  directory misses them — that is how `a=90` (`DeleteUser`, deletes a user straight from
  `$_GET`), `a=92`, `a=52` and `a=26` were initially left unguarded.
- **`$_REQUEST` means GET works.** A processor whose UI only ever posts is still reachable by
  query string if it reads `$_REQUEST`, so it belongs in `MUTATING_GET_ACTIONS` too.

Already covered, do not add a second scheme: requests with no manager session (the login flow is
deliberately exempt), the theme AJAX endpoints that require `X-Requested-With: XMLHttpRequest`
plus POST (`manager/media/style/*/ajax.php`), and the file manager's own single-use
`checkToken()` / `makeToken()` pair in `core/functions/actions/files.php`.

Both halves are pinned by `core/tests/Unit/Security/ManagerCsrfCoverageTest.php`, which scans the
shipped views for untokenised forms and links. It checks against hand-maintained lists, so extend
those lists when you add an action — a green suite is not proof that a new action is guarded.

---

### Manager menu order

Managers drag the entries of the manager menu (`manager/media/script/menu-order.js`, action 203). The order is
JSON in the setting `manager_menu_order` (`EvolutionCMS\Support\ManagerMenuOrder`): the system setting is the
order of the site, the user setting a manager's own, which wins menu by menu. It is applied after
`OnManagerMenuPrerender` by rewriting column 9, so an entry a plugin adds is ordered like any other. A module
registered from code is stored by its file: its id is a hash of a name that packages translate. An entry needs
a stable row id to keep its place.

---

### File manager access rules

The classic file manager (`manager/actions/files.dynamic.php`, helpers in
`core/functions/actions/files.php`) decides access in three layers. Every write path must go through
them; do not add a second scheme.

**1. Folders, by permission** - `fileManagerProtectedPaths()`. A listed folder is blocked for
reading, saving, deleting, uploading and ZIP extraction unless the user holds the permission. No
folder is protected unconditionally.

| Folder(s) | Open if the user has |
|---|---|
| `temp/backup`, `assets/backup` | `bk_manager` |
| `assets/plugins` | `save_plugin` |
| `assets/snippets` | `save_snippet` |
| `assets/templates` | `save_template` |
| `assets/modules` | `save_module` |
| `assets/cache` | `empty_cache` |
| `temp/import`, `assets/import` | `import_static` |
| `temp/export`, `assets/export` | `export_static` |
| `manager/`, `core/` | any one of `save_snippet`, `save_plugin`, `save_module` (`fileManagerMayRunCode()`) |
| every view path (`config('view.paths')`, by default `views/`; `fileManagerTemplateViewPaths()`) | the same code permission: a template file there is executed by its engine, whatever the extension |
| everything else under `filemanager_path` | `file_manager` only |

`save_snippet`, `save_plugin` and `save_module` store PHP that the server runs, so whoever holds one
can already change anything under `core/` and `manager/`. `save_template` does not: a database
template only calls existing snippets.

That set lives in one place, `EvolutionCMS\Support\BackendCodePermissions` (`PERMISSIONS`,
`granted()`, `grantedBy()`). Any action that lets a manager store backend code (PHP, or SQL, which
reaches PHP) must ask it rather than list permissions of its own: executable file names, template
files, `@EVAL` / `@SELECT` / `@INCLUDE` TV bindings, and database restore all do. It does not cover
client-side code: JS or HTML in a chunk or document is governed by that element's permission.
Test: `core/tests/Unit/Security/BackendCodePermissionsTest.php`.

A template file is a different thing from a database template, even though both are saved from the
same form. A file under a view path is rendered by an engine that **executes** it — the `php` engine
is a bare `include`, `blade.php` compiles to PHP, and a plugin can register `latte`, `twig` and
others through `view.template_engines`. So writing or scaffolding a template file is authoring
server-side code, whatever the extension, and there is no "safe" engine to allow-list. That write
needs a code permission (`fileManagerMayRunCode()`: one of `save_snippet` / `save_plugin` /
`save_module`), **not** `save_template`. Two paths reach it, and both enforce it:

- Both file managers, through the view-path row of layer 1 (`fileManagerTemplateViewPaths()`; a view
  path is not `assets/templates`: that folder holds parsed front-end HTML and stays on `save_template`).
  Test: `TemplateFileWritePermissionTest.php`.
- `manager/processors/save_template.processor.php`, when the form posts `templatesource=file` or asks
  for a file to be created. It calls `EvolutionCMS\Support\TemplateFileGuard` before touching the
  filesystem; a `save_template`-only user keeps database templates and is refused the file. Do not
  add another template-file write path that skips this guard. Test:
  `core/tests/Unit/Security/TemplateFileWritePermissionTest.php`.

**2. File names** - `checkExtension()`, used by upload, new file, rename and ZIP extraction.

| Name                                                                                                                                                                       | Allowed when |
|----------------------------------------------------------------------------------------------------------------------------------------------------------------------------|---|
| Executable or server-config name (`fileManagerIsExecutableName()`: a server-script extension anywhere in the name - `php*`, `phps`, `phtml`, `pht`, `phar`, `inc`, `cgi`, `pl`, `py`, `sh`, `asp`, `aspx`, `jsp` - or exactly `.htaccess`, `.htpasswd`, `.user.ini`, `.env`, `web.config`) | the user may run code (`fileManagerMayRunCode()`) **and** the extension is in the allowed lists |
| Any other name                                                                                                                                                             | the extension is in `upload_files` / `upload_images` / `upload_media` |

A Windows device name (`CON`, `NUL`, `COM1.jpg` ...; `fileManagerIsReservedDeviceName()`) is refused on every platform, in both file managers: on PHP before 8.3.35 / 8.4.26 / 8.5.11 (CVE-2026-17545) a filesystem call on one can hang the worker. The check also covers folder names and every path segment a request sends (`fileManagerRefuseReservedName()`), and runs before the first filesystem probe: in `fileManagerResolvePath()`, `fileManagerPathContainsLink()`, `fileManagerIsSafeWriteTarget()`, folder rename, and the media browser (`checkInputDir()`, `refuseReservedRequestNames()`).

The executable-name ban does not depend on those lists. `textsave()` applies it too: an existing
executable file cannot be edited without the code permission. Nor can it be removed or displaced:
whoever may not write code may not delete, rename or move it either. Deleting or renaming a file or
link of an executable name, or a folder holding one at any depth (a link the file managers pass is
a folder whose code counts; any other link counts by its own name and is not followed), needs the code permission in both file managers (`fileManagerCodeRemovalDenied()`
in the classic one, `refuseCodeRemoval()` in the media browser, both on `fileManagerCodeEntry()`).
The name check also catches the spellings Windows turns into such a file: trailing dots and spaces
(`.htaccess.`) and NTFS streams (`.htaccess:x`, `shell.php::$DATA`).

**3. File groups** - only when the "Use access permissions" setting (`use_udperms`, user/document permissions: access control via user groups and resource groups) is on; administrators (role 1) are exempt.

| Operation | Requirement |
|---|---|
| Browse or enter a path | membership in a group of every restricted ancestor folder |
| Modify or delete an existing file | the same, and the file is not at the top level |
| Rename, move or delete an existing entry (media browser too) | the top-level rule of the classic manager, measured from the manager's own `filemanager_path` (`canModifyExisting()` in `browser.php`) |
| Delete a link | removing a symlink or junction (a passable one through the folder or file delete, any other through `deletelink`) removes the link only and never forgets the groups stored under its name, which apply again if the link returns |
| Upload over an existing file | the file's own restrictions, not just the folder's (`fileManagerCanModifyExistingPath()`); the file keeps them and is **not** given the folder's groups. In the media browser the user is asked first (`on_conflict` of `act_upload()`: `ask`, `rename`, `overwrite`; a client that sends none gets a numbered name), and replacing needs what deleting the file needs (`mayReplaceFile()`). `overwrite` counts only for the file the user was asked about: `approved` must be its current `fileRevision()` (real path and contents), compared under the upload lock right before the rename; otherwise nothing is replaced and the question comes back |
| Copy / duplicate (both file managers) | access is an AND over the restricted folders on the way and the file itself, each an OR over its groups, which one set of groups on one key cannot say. `FileManagerAccess::carriedRestrictions()` keeps the groups that satisfy every set the destination does not already enforce; the copy is refused when there are none, and when the destination is the ACL root itself or lies outside it (no per-entry row can be stored there). Never store the union of the groups. A copy takes `replaceRestrictions()` and a rename or move takes `moveRestrictions()`, which first drops rows left at the free destination by files removed outside the CMS. Rows are matched by the exact stored path (`exactRows()`), and the `file_groups.file` column is case-sensitive (on MySQL the binary collation of the column's own character set: converting it to utf8mb4 would push the indexed column past the MyISAM key limit), because on a case-sensitive file system `report.txt` and `REPORT.txt` are two files |
| Any name the media browser writes (copy, move, upload, thumbnail) | the destination is free (an upload that replaces a file is written to a free name beside it and renamed over it, never written into it; an upload under a free name is published from such a file with `publishUpload()`: `link()`, else `copyExclusive()`, which fail on a taken name even without the upload lock, never `rename()` or `move_uploaded_file()` onto the name), a dangling symlink counts as taken (`isTaken()`), and copies are made exclusively with `copyExclusive()` (`fopen` mode `x`), never `copy()` through a link |
| Move (media browser) | the same `carriedRestrictions()`, read before the move and applied with `replaceRestrictions()` after it (a moved file brings its own, possibly wider, groups); refused when no set expresses it |
| ZIP extraction | the archive and the target folder, and **each entry** via `fileManagerZipWriteGuard()` |
| ZIP extraction, source archive | the archive itself must pass the folder rules of layer 1 too (not only its group access) |
| ZIP extraction, inherited groups | only files the archive **created** receive the folder's groups (`$created` of `fileManagerExtractZip()`) |
| Saving groups of a file | the groups section needs `manage_groups` or `manage_document_permissions`; without `manage_groups` a user adds or removes only groups they belong to, and may not touch a file that carries a group they are not in. Leaving it with no direct group at all is "make public" and needs `manage_groups` |

**Always enforced**

- Paths outside `filemanager_path` are rejected, and `..` never climbs above the root.
- Links below a root are the operator's (the CMS never creates one), so a link to somewhere new is a folder (or file) like any other: a shared upload folder, a plugin checked out elsewhere, images linked in from another disk. Absolute or relative, whatever its spelling, it is judged by its real target (`fileManagerPassableLinkTarget()`), and passed when that target exists and is new: not inside or around the ACL root, not around the folder the link sits in (a loop), not inside or around anything the walk has named already (where it started, the links it passed), not inside shared storage that a type-folder link names (`fileManagerSharedTypeRoots()`). Any of those would give a file a second name, and file groups are keyed by name, so a group on `team` would not hold `public/link-to-team`. A passed link is named by its own path, never resolved (`fileManagerCanonicalPath()`, which also puts each part into its stored letter case and accepts any spelling of the root: a hosting `public_html` chain or a release link above it), and every rule applies by that name: the folders of layer 1 (`fileManagerProtectedPaths()` holds each by its real path and by its name, so a protected folder may itself be a link), file groups, the executable-name rule, the type folder of the media browser. A protected folder is also matched by where a path lands (`fileManagerPathSpellings()`: the real path of its nearest existing ancestor, the rest appended), so a link to a view path outside the site does not open it under another name; removing a link resolves only the folder it sits in. Past a link, `..` is refused: it climbs in the link's target, not back where the server walks. Two separate links to one outside folder cannot be told apart from here; the operator should not make them, and a server without `FollowSymLinks` does not serve what the CMS then opens. Tests: `SharedTypeRootRequestTest.php` (a web request through the real browser constructor), `SharedBrowserAccessTest.php`.
- A path that passes through any other link below the root is rejected as a whole (`fileManagerPathContainsLink()`): in the classic manager, uploads, direct edit and delete, and the media browser (`isInsideTypeDir()`); a write never goes to a path that is itself a link, dangling or not (`fileManagerIsSafeWriteTarget()`, text saves and uploads over an existing name included): the checks see the link's name, the write would land in its target. Both file managers list such a link as an inert entry: no web URL, drill-down, thumbnail or selection (a link may lead anywhere, and the web server would serve its target unchecked). The one action is removing the link itself (`mode=deletelink`, `act_deleteLink`), judged by the link's own path, never resolved: the top-level and group rules of an existing entry, and no link where a protected folder belongs; the target and its groups stay. Its target is shown only as a path relative to the link, and only when it lies inside the manager's root (the media browser: the type folder) and the manager may reach it (`fileManagerRelativeLinkTarget()`); a `../../` or absolute target outside, or a restricted one, is shown as "outside the file manager or not accessible", never as a path. Links are never created: a link entry in a ZIP is not extracted (neither as a link nor as a file holding its path) but reported (`fileManagerExtractZip()` `$links`), a directory archive stores a link as a link entry with that same relative target or leaves it out, and a folder copy leaves it out, passable or not. The media browser serves no thumbnail whose cached path or original runs through a link it does not pass. Nor does it write, rename, copy, move or empty the thumbnail cache through one (`isSafeThumbPath()`, measured from the upload root, so a link at the cache root itself is refused too, before anything is probed or created).
- Path comparison (`FileManagerAccess::isWithin()`) ignores case on Windows, and ZIP entries are
  resolved to the stored letter case (`fileManagerCanonicalCase()`) before the checks.
- The media browser (KCFinder) follows the same rules: it stays out of the folders of layer 1 (`isInProtectedFolder()`), applies the executable-name rule to every name it writes (`validateFilename()`, including the final name of an upload), its temporary download archives carry the `kcf-download-` prefix and are the only `.zip` files it ever cleans up, and a folder rename never replaces an existing destination.
- The media browser keys file groups by the name of its type folder below the ACL root, then the path below it by name (`getFileGroupsRelPath()`, `FileBrowserAccess::resolveAclPath()`), so a type folder moved to shared storage (`rb_base_dir` outside the release, `assets/images` a link to it) keeps its `assets/images/...` rows, the same keys the classic manager uses for it. The type folder is named by its real path below the ACL root, else by a passable link to it below the root, else by the site-side spelling of the configured `rb_base_url` (`_siteUploadURL`) once realpath proves it is the same folder; never by KCFinder's `typeURL`, which it resolves against the browser script. An unproven name inside the ACL root refuses every group-checked action and logs it, while a type folder the site serves from outside the ACL root (a narrowed `filemanager_path`) carries no groups, as anything else outside it. In the classic manager the link that stands for a type folder (`fileManagerSharedTypeRootAt()`) is listed as the folder and entered, but never deleted, renamed or unlinked.
- ZIP entries with absolute paths, `:` or `..` segments are skipped.

**Refusals are logged.** Every refusal above is written to the event log (a warning from source `File manager`, with the manager as its user), where administrators read it: `fileManagerLogDenied()` / `fileManagerDenied()` in the classic manager and its ZIP extraction, `logDenied()` in the media browser. Log the rule that refused, not routine misses (an extension that is merely not on the allowed list is not logged; an executable name is). Values from the request are escaped, one line per refusal, at most 20 per request. A new refusal that only returns a message is incomplete.

When you add a file manager write path, apply layer 1 (`fileManagerPathIsProtected()`), the name rule
for any new or changed name, and layer 3 for any existing file it touches. Tests:
`core/tests/Unit/Security/FileManagerWritePathChecksTest.php` and `FileManagerPathContainmentTest.php`.

### Database backup and restore rules

The Backup manager (`manager/actions/bkmanager.static.php`, action 93) needs `bk_manager`.

| Operation | Requirement |
|---|---|
| Download a dump, take a snapshot | `bk_manager` |
| Restore (`restore1` pasted/uploaded SQL, `restore2` a snapshot, plain or `.sql.gz`) | `bk_manager` **and** `BackendCodePermissions::granted()`, checked before any mode runs; the snapshot name must match `[A-Za-z0-9_.-]+\.sql(\.gz)?` and resolve inside `snapshot_path` |
| Queued snapshot through the optional sTask worker (`EvolutionCMS\Workers\DatabaseBackup`) | the same `bk_manager`. sTask itself checks nothing: its run endpoint and workers table create a task of any active worker for any manager, and the task runs later without a session. So the worker checks twice: `createTask()` asks the session, `taskMake()` asks `BackgroundDatabaseBackup::userMayBackup()` about the task's `started_by` (exists, not blocked, role holds `bk_manager`) |
| Scheduled snapshot (sTask scheduler, CLI) | runs as the manager stored in the worker setting `backup_authorized_by`. Only `BackgroundDatabaseBackup::authorizeSchedule()` (listener on `eloquent.saving` of `sWorker`) writes it: the manager who saves the worker, when the schedule is on and they hold `bk_manager`, otherwise 0; a posted value never counts, a save without a manager session keeps the stored one. A queued scheduled task (meta `backup_scheduled`) is refused once that authorisation no longer names its `started_by` |

There is no queued restore. Do not add one, nor another way to start a snapshot, without these checks.
Tests: `core/tests/Unit/Security/BackgroundBackupPermissionTest.php`, `BackendCodePermissionsTest.php`, `BackupManagerShellTest.php`.

### Server offset time rules

`server_offset_time` is deprecated and goes in 3.7 (`EvolutionCMS\Support\ServerOffset`). Empty, what new installs
seed, is automatic: no offset, and `toDateFormat()`, `toTimeStamp()` and the manager's displays work in the
site timezone, daylight saving time included, as `date()` does. A number, `0` included, is a fixed offset **from UTC**:
stored times are UTC plus it and the core shows them as UTC (`Core::timestampTimezone()`), never in the server's or the
site's timezone. `getConfig('server_offset_time')` is always seconds (0 when automatic); ask
`usesAutomaticServerOffset()` for the mode.

- An update never changes the stored value: a `0` from the old seed cannot be told from an explicit choice of UTC,
  so it stays UTC until an administrator picks Automatic. A site without the row falls back to the factory `0`.

- Show a legacy timestamp (`time() + server_offset_time`, `createdon`, `editedon`, `lasthit`...) with
  `evo()->formatTimestamp($ts, $format)` or `toDateFormat()`, never `date()`, which adds the PHP zone on top.
- Switching between automatic and a number on the settings page rewrites the stored times (`convertStoredTimes()`):
  `event_log.createdon` loses or gains the offset, `pub_date` / `unpub_date` keep their wall clock. Document and
  element `createdon` / `editedon` are not touched: models store plain `time()` there, the element processors add
  the offset. A column belongs in `ServerOffset::RECORDED_COLUMNS` only when every writer adds the offset.

Test: `core/tests/Unit/Support/ServerOffsetTest.php`.

### Password recovery rules

The "Forgot your password?" form of the login screen (`ManagerTheme::repairPassword()`,
`PasswordRecoveryService::requestByEmail()`) must not tell an outsider which addresses are accounts:
a manager's e-mail address is a phishing target.

- One answer for an unknown address, a blocked account, a mail that failed and a mail that was sent.
  A failure goes to the event log (source `Auth`), by user id, never with the address asked for.
- The address arrives by POST (`repair_email`), never in a URL.
- Limits of `cms.auth.recovery`: requests per client address (`REMOTE_ADDR`, not a forwarded header),
  counted whatever they ask for and the only refusal shown; mails per account, enforced silently.

- The token and the mail are issued after the reply, through `Core::deferAfterResponse()`: PHP-FPM, FrankenPHP
  (classic and worker mode) and LiteSpeed release the client first. Where nothing can (Apache mod_php), every
  answered request keeps its connection open for `hold` seconds instead, so its length says nothing either.

Do not add a reply, a log line, a wait or a second entry point that differs by whether the account exists.
Test: `core/tests/Unit/Security/PasswordRecoveryRequestTest.php`.

### Two-factor authentication rules

`EvolutionCMS\Auth\TwoFactor` decides whether a login needs a second step and keeps what users have set up.

- The gate (`TwoFactor::gate()`) sits in `PipelineUserManager`, inside the package's login classes, between the
  accepted first factor and the session: `login`, `loginById`, `hashLogin` and `loginByIdWithoutPipeline` all pass it.
  Any new way into a session goes through one of them. `withoutChallenge()` is the only way round, for a first factor
  that is two by itself (a passkey with user verification) or an administrator's impersonation; never decide it from
  request data. `artisan` is not asked.
- A refusal that waits for the second step is a `ServiceActionException` with the code `TwoFactor::PENDING`; the
  attempt is in the session (`pending()`), `complete()` finishes it. Website logins: a browser is redirected to
  `index.php?evo_two_factor=1` (a site replaces its design with `views/two_factor.blade.php`), a script gets the exception,
  a stateless client sends `two_factor_code` along with the password.
- Which method applies: the administrator's override for the user, else the site setting `two_factor_method`
  (read from the database, not from the merged user configuration), else, while that is `off`, the user's own choice.
  The override is not a user setting: those are rewritten by every save of the user form and merged into the
  configuration. Override, reset and site setting need `security_settings`. A site method is accepted only from a
  manager who has passed it; a lost one is undone with `'two_factor_method' => 'off'` in
  `core/custom/config/cms/settings.php` and `cache:clear-full`.
- Everything stored is in `user_two_factor`, changed by compare-and-swap, so that no code is used twice. Recovery codes
  are kept as hashes. Attempts are counted before the answer is checked, in one statement, with the counter and the
  lock of wrong passwords. Codes never go into a mail subject or a log: the event log keeps subjects.
- Plugins add a method on `OnTwoFactorMethods` with `$twoFactor->extend($key, new class extends TwoFactorMethod {...})`;
  it then is in the settings, the user form and the user's page (manager action 202). A method whose plugin is gone
  falls back to TOTP, if set up, else e-mail, never to an open door.
- The login template stays the site's: `ControllersSERSTWOFACTOR` replaces only its form.
- Few autoloader entries: built-in methods and the QR code are files of `core/includes/two_factor` that return an
  anonymous class or a closure. A frontend request loads none of this; the query parameter is spelled out in
  `Core::processRoutes()` and `RoutingServiceProvider` for that reason.

Test: `core/tests/Unit/Security/TwoFactorTest.php` (with `Fixtures/two-factor-harness.php`).

---

## Dependencies of Note

- **Laravel 13** components (illuminate/*) — container, ORM, routing, events, cache, queue
- **Pest 5** — test framework
- **Tracy 2** — debug/profiling bar
- **evolutioncms-services/document-manager** and **user-manager** — official service packages
- **phpmailer/phpmailer 7** — mail sending
- **guzzlehttp/guzzle 8** — HTTP client

---

## What to Avoid

- **Do not edit files in `core/src/Legacy/`** unless fixing a specific legacy bug. This code is excluded from static analysis and is being gradually deprecated.
- **Do not commit to `3.5.x` directly.** Open a PR.
- **Do not modify `core/config/`** for site-specific settings — use `core/custom/config/` instead.
- **Do not add files to `assets/cache/`** — it is auto-generated and git-ignored.
- **Do not use `$modx`** — it is deprecated. Use `evo()` helper.
- **Do not add a manager action that changes state without a CSRF token.** See *CSRF rules for manager actions*. A state-changing action reachable by GET must also be listed in `VerifyCsrfToken::MUTATING_GET_ACTIONS`.
- **PHPStan error count must not increase.** Run `composer analyze` before submitting a PR.
