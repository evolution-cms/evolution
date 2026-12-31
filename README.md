# Evolution CMS

![Evolution CMS](https://github.com/evolution-cms/evolution/raw/HEAD/.github/assets/readme-hero.jpg)

[![CMS Evolution](https://img.shields.io/badge/CMS-Evolution-brightgreen.svg)](https://packagist.org/packages/evolution-cms/evolution)
[![GitHub release](https://img.shields.io/github/release/evolution-cms/evolution.svg)](https://github.com/evolution-cms/evolution/releases)
[![PHP supported](https://img.shields.io/badge/PHP_supported-8.3_%7C_8.4_%7C_8.5-777BB4?logo=php&logoColor=white)](#php-compatibility)
[![PHP recommended](https://img.shields.io/badge/PHP_recommended-8.4-2ea44f?logo=php&logoColor=white)](#php-compatibility)
[![Issues](https://img.shields.io/github/issues-closed-raw/evolution-cms/evolution.svg?maxAge=2592000)](https://github.com/evolution-cms/evolution/issues)
[![Total Installs](https://img.shields.io/packagist/dt/evolution-cms/evolution)](https://packagist.org/packages/evolution-cms/evolution)
[![Code quality](https://img.shields.io/scrutinizer/g/evolution-cms/evolution.svg?maxAge=2592000&b=develop)](https://scrutinizer-ci.com/g/evolution-cms/evolution/?branch=develop)
[![Documentation](https://img.shields.io/badge/Documentation-processed-orange.svg)](https://github.com/evolution-cms/docs/)


## What is Evolution CMS

**Evolution CMS** is an open source Content Management System and Application Framework.

## History

Initially inspired by Etomite 0.6, the project became MODX Evolution, the original MODX codebase developed by Raymond Irving, the MODX team, and its contributors.

In 2016, MODX transferred stewardship of Evolution to the team that had already been responsible for its development and releases. On April 18, 2017, MODX [officially recognized Evolution CMS as an independent project and formalized the handover](https://modx.com/blog/evolution-cms-has-a-new-home).

Development continues in [evolution-cms/evolution](https://github.com/evolution-cms/evolution) as the direct continuation of MODX Evolution. The former [modxcms/evolution](https://github.com/modxcms/evolution) repository was archived in March 2021 and is now read-only.

Other repositories derived from Evolution CMS are independent downstream forks or distributions and do not represent the project lineage established by the MODX Evolution team.

## Project leadership

Evolution CMS is currently led and maintained by:

- [Dmytro Lukianenko](https://github.com/Dmi3yy), Project Owner
- [Serhii Korneliuk](https://github.com/Seiger), CTO & Core Maintainer
- [Artur Kyryliuk](https://github.com/elcreator), Core Maintainer

The project is supported by an international community of maintainers and contributors.

See the [Evolution CMS Team](https://evo.im/team.html) for more information.

## License

**Evolution CMS** is distributed under the **GPL v3 or later** license.

### Name clarification

**Evolution CMS**, formerly **MODX Evolution**, is a web content management system originating from the MODX project.

It is not affiliated with Yamaha Corporation, Yamaha MODX/MODX+ synthesizers, or any Yamaha sound libraries, expansion packs, or products using the name “Evolution”.

## Features

**Evolution CMS** provides a fast, lightweight and powerful framework on which to deploy and secure your website and web applications.

For example, it gives you a true system for registered web users and groups that is separate from administration users. You can grant some web users access to one page and others access to another page.

For content management, you can easily duplicate documents, folders (and all their children!), chunks and snippets.

Most significant, though, is **Evolution CMS's** ability to empower you to quickly and easily create and maintain a rich and dynamic website like never before.

## Install
You can use the single click installer: [Evolution CMS Installer](https://github.com/evolution-cms/installer)

To try a build or to develop Evolution CMS in Docker, see [Running Evolution CMS in Docker](.github/docker/README.md).

### PHP compatibility

Evolution CMS **3.5.x** requires **PHP 8.3 or later within PHP 8.x** (`^8.3` in [core/composer.json](core/composer.json)).

| PHP version | Evolution CMS support | Recommendation |
| --- | --- | --- |
| **8.3** | Supported; minimum required version | Suitable for existing installations |
| **8.4** | Supported | **Recommended for production and new installations** |
| **8.5** | Supported | Check installed extras and custom code before upgrading |
| **8.6** | Supported with the shipped Illuminate compatibility backports | Check installed extras and custom code before upgrading |

The [CI workflow](.github/workflows/ci.yml) runs unit tests and static analysis on PHP **8.3, 8.4, 8.5 and stable 8.6** as required matrix jobs.

Use the latest patch release of your chosen PHP version. See the [PHP support lifecycle](https://www.php.net/supported-versions.php) for maintenance and security support dates.

## Development tests

Install runtime dependencies from `core/` and development tools from the repository
root, then run `composer test` from either directory:

```bash
composer install --working-dir=core
composer install
composer test
```

Pest, Mockery and PHPStan live in the root `vendor/`; the CMS uses `core/vendor/`.
This keeps Pest 5's Symfony Process 8 requirement separate from Illuminate 12's
Symfony Process 7 requirement on PHP 8.6. PHP 8.3 can still resolve Pest 4.
Security advisories remain enabled in both dependency sets. A production install
in `core/` does not need the root development tools or a PHP platform override.

The repository ships PHP 8.6 backports for Illuminate 12. Composer reapplies them
before generating its autoloader; managed CMS updates also apply them when they
disable Composer scripts. When intentionally running Composer with `--no-scripts`
by hand, run `php core/functions/patch-illuminate.php` before booting the CMS.
The backport validates known source before replacing files and stops on an
unrecognized deprecated call. It adds no package dependency and does not change
PHP error-reporting settings.

## Update and switch versions

A site can move between a release (such as `3.5.8`), the `3.5.x` development branch (nightly) and a fork in either direction. Take a database backup first: a switch back to an older release keeps the database schema of the newer one.

### With Artisan (recommended)

Run from the `core/` directory:

| Command | What it does |
| --- | --- |
| `php artisan make:site` | Updates along the line the site runs. A release moves to the newest release of its major version, a site on `3.5.x` takes the latest `3.5.x` again (run it every night to follow the nightly), a site on a fork branch takes that branch again. It never moves a site back to an older release. |
| `php artisan make:site update 3.5.x` | Switches to the `3.5.x` branch. The site stays on it until a version is passed again. |
| `php artisan make:site update 3.5.8` | Switches to a release, also an older one (back from `3.5.x` or from a fork). |
| `php artisan make:site update nightly-3.5.x` | Switches to the nightly build tag. |
| `php artisan make:site update https://github.com/<owner>/evolution/tree/<branch>` | Switches to a branch or tag of a fork, as GitHub shows it in the browser. `.../releases/tag/<tag>` and `.../commit/<hash>` work too. A plain `make:site` then stays on that branch of the fork. |
| `php artisan make:site update <branch> --repository=<owner>/evolution` | The same as the URL form. |

The branch, tag or fork a site was updated from is noted in `core/factory/version.php` (`ref`, `repository`); a release removes the note again. The command exits with a non-zero code when nothing was changed because of an error (a branch that does not exist, GitHub not reachable or rate limited, custom packages that do not fit).

### Custom Composer packages

Packages added through `core/custom/composer.json` are kept on every update and switch, at the versions the site runs, together with the packages only they need. Every update path follows the same rules:

- Before anything changes, a Composer dry run checks them against the target version. `make:site` runs it on the downloaded archive, so a refusal leaves the site untouched. The check covers every requirement of `core/custom/composer.json`, also a constraint on a package the core requires itself (the custom constraint replaces the core's one), and path repositories such as `custom/packages/*` still lead to the site's own folders.
- Composer may only install those versions. If it would choose other versions, or move or remove a package the release ships (Laravel, Symfony...), the update stops and lists the changes. To accept them, press *Allow and update* in the update window of the manager, run `make:site ... --update-custom-packages` or `cli-install.php ... --updateCustomPackages=y`, or run the printed `composer update` command yourself.
- `make:site` resolves the packages once, in the unpacked version, and installs exactly that `composer.lock`. If it differs from what the check showed, the update stops and lists the changes again.
- The versions of each restore are noted in `core/custom/composer.installed.json` (an update package never ships that file), so the installers know them after the files of another version were laid over the site.
- The copy of Composer in `core/vendor` is never allowed to replace the packages it runs on, however it was chosen (`COMPOSER_BINARY`, the `PATH`, a wrapper script). `make:site` checks this on every update that runs it, with or without custom packages: a release whose `vendor/` differs from its own lock (3.5.8 does) would make `composer install` replace them. Use a standalone Composer then.

### With Composer or an archive and the CLI installer

Get the files of the version you want, lay them over the site and run the installer in update mode:

```bash
composer create-project --no-install evolution-cms/evolution /tmp/evo 3.5.x-dev   # or 3.5.8
cp -a /tmp/evo/. /path/to/site/          # or unpack a release / branch archive there
cd /path/to/site/install
php cli-install.php --typeInstall=2 --removeInstall=y
```

The update runs the migrations, then restores the packages of `core/custom/composer.json` (add `--skipComposer=y` to leave Composer alone; it then prints the command to run). The `install/` folder is removed afterwards. When the packages cannot be restored, the update ends incomplete: the installer exits with code 1, prints the command to run and keeps `install/`.

Instead of the last two lines you can open `/install/` in the browser while logged into the manager and choose the update. The web installer restores the custom packages as well when the server lets it run Composer. Otherwise its results page reports the update as incomplete, lists the packages with the command to run in a terminal, and keeps the `install/` folder.

### From the manager

The update widget on the dashboard follows the line the site runs. A release is offered newer releases. A site updated from `3.5.x`, `nightly-3.5.x` or a fork branch is offered that branch again once it has new commits (with a link to the changes), from the repository it came from. **Manual update (WEB)** queues `make:site` for that target, so everything above applies. To leave a branch for a release, run `php artisan make:site update <release>`.

### Things to know

- Moving from **3.5.8** to `3.5.x` is done by the 3.5.8 updater, which reports the old version at the end; the site is on `3.5.x` all the same. Its CLI installer cannot restore custom Composer packages, so switch back to 3.5.8 with `make:site update 3.5.8` rather than with its `cli-install.php`.
- After a git pull or rsync of new code, with no update step, run `php artisan migrate` and `composer update <your custom packages>` in `core/`. Compiled templates refresh by themselves.
- An old fork branch is an old version of Evolution CMS: switching to it is a downgrade.

## References

Official Website:
https://evo.im/

Telegram group:
https://t.me/evolutioncms

English Forum:
https://forum.evo.im

Download:
https://github.com/evolution-cms/evolution/releases

Extras / Add-ons:
https://evo.im/extras/

Documentation:
https://docs.evo.im

Youtube:
https://www.youtube.com/channel/UCS7ZUn62Qln_OhHSVaFTTig
