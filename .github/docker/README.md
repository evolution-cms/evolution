# Running Evolution CMS in Docker

There are two ways, for two purposes. Pick by what you need:

| | Try it: the published image | Develop it: the checkout in Docker |
|---|---|---|
| What runs | A site installed at build time, baked into `ghcr.io/evolution-cms/evolution` | Your `git clone`, mounted into a PHP + Apache container |
| Edits on the host | Not seen by the container | Seen at once |
| Database | SQLite, inside the image | MySQL (default), MariaDB or PostgreSQL |
| Use it for | A quick look, a demo, checking whether a bug is still there on the latest build | Work on the core or on extras, reviewing pull requests, running the tests |
| Start with | `docker run` (below) | `.github/docker/evo-docker up` (below) |

Neither is a production setup. A production site is installed with the installer
([evolution-cms/installer](https://github.com/evolution-cms/installer)) on its own server.

## Try it: the published image

```bash
docker run -d --name evo -p 127.0.0.1:8080:80 \
    -v evo-site:/var/www/html \
    ghcr.io/evolution-cms/evolution:3.6.x
```

Open http://localhost:8080/ and the manager at http://localhost:8080/manager/
(user `admin`, password `Passw0rd123`: the image is a public demo, so do not expose it).

- **Tags.** `3.6.x` and `3.5.x` follow the head of those branches and are rebuilt on every
  push: the same tag gives a newer build later. For a fixed build use a tag with the commit,
  such as `3.6.x-<sha>`. Other PHP versions: `3.6.x-php8.5`; other servers: `3.6.x-php8.4-nginx`,
  `3.6.x-php8.4-frankenphp` (`.github/workflows/build.yml` builds them all).
- **Data.** The site, its SQLite database (`core/database/evolution.sqlite`) and uploads live in
  `/var/www/html`. With the named volume above they survive `docker rm` and a new container;
  without it they go with the container. A volume keeps the files of the image it was first
  filled from: to see a newer build, start with a new volume (`docker volume rm evo-site`).
- **Scheduler.** The container also runs `php artisan schedule:work`, which the manager needs for
  package installs, updates and backups. `-e EVO_SCHEDULER=0` turns it off.
- **Long-running workers** (FrankenPHP worker mode): see [WORKER.md](WORKER.md).

## Develop it: the checkout in Docker

Requirements: Docker with Compose v2.20 or later, and bash. On Windows, use WSL2 and keep the
checkout inside the WSL file system. Run it as the owner of the checkout, not as root. Rootless
Docker and Podman map user ids differently and are not supported.

```bash
git clone -b 3.6.x https://github.com/evolution-cms/evolution.git
cd evolution
.github/docker/evo-docker up        # build and start; waits until everything is healthy
.github/docker/evo-docker install   # composer install + the CLI installer
```

`install` prints the manager address and the user `admin` with a generated password (set
`EVO_ADMIN_PASSWORD` to choose one). The site is at http://localhost:8080/.

Then:

```bash
.github/docker/evo-docker artisan cache:clear-full   # php core/artisan ...
.github/docker/evo-docker composer install          # Composer in core/
.github/docker/evo-docker artisan package:installrequire vendor/package "*"   # add a package
.github/docker/evo-docker test                       # Pest, as composer test
.github/docker/evo-docker analyze                    # PHPStan, as composer analyze
.github/docker/evo-docker shell                      # a shell in the site container
.github/docker/evo-docker db                         # the database client
.github/docker/evo-docker logs -f                    # container logs
.github/docker/evo-docker down                       # stop; `down -v` also deletes the database
.github/docker/evo-docker help                       # everything else
```

All commands work without a terminal (scripts, CI, coding agents).

### What it runs

`.github/docker/evo-docker` is a thin wrapper around `docker compose -f .github/docker/dev/compose.yml`;
`.github/docker/evo-docker compose ...` passes anything else through.

| Service | What it is |
|---|---|
| `web` | PHP + Apache from [apache/Dockerfile](apache/Dockerfile), the runtime the CI and the published image use. The checkout is mounted at `/var/www/html`. On start it copies `ht.access` to `.htaccess` (friendly URLs, no access to `.git`, `core/` and the like) unless a `.htaccess` is already there. |
| `scheduler` | The same image running `php core/artisan schedule:work` once the site is installed. |
| `mysql` / `mariadb` / `pgsql` | The database chosen with `EVO_DB`; data in a named volume. |
| `mailpit` | With `COMPOSE_PROFILES=<db>,mail`: catches the site's mail at http://localhost:8025 (SMTP host `mailpit`, port 1025). |

### Settings

Copy [dev/.env.example](dev/.env.example) to `.github/docker/dev/.env` (ignored by git), or
set the variables in the environment, which takes precedence over `.env`, as in Compose. The
ones most often changed:

| Variable | Default | |
|---|---|---|
| `EVO_DB` | `mysql` | `mysql`, `mariadb` or `pgsql`. Changing it means installing again. |
| `EVO_PHP` | `8.4` | PHP version of the runtime image. |
| `EVO_HTTP_PORT` | `8080` | Site port on the host. |
| `EVO_DB_PORT` | `33306` (`54320` for PostgreSQL) | Database port on the host, for a desktop client. |
| `EVO_MYSQL_VERSION` | `9.7` | Also `EVO_MARIADB_VERSION` (`11.8`), `EVO_POSTGRES_VERSION` (`18.6`, 18 or later). |
| `COMPOSE_PROFILES` | the value of `EVO_DB` | Services to start besides `web` and `scheduler`: the database, plus `mail` for Mailpit (`mysql,mail`). |
| `COMPOSE_PROJECT_NAME` | `evo-dev` | Compose's own setting: give each checkout its own name (and other ports) to run several at once. |

Database credentials: database `evo`, user `evo`, password `secret` (host `mysql`, `mariadb` or
`pgsql` from inside the containers).

### Files belong to you, the site runs as you

The checkout stays owned by your user. The containers start as root only to give the `www-data`
user your uid and gid (`EVO_UID` / `EVO_GID`, filled in by `.github/docker/evo-docker` from `id -u` /
`id -g`); Apache, the scheduler and every command then run as that user, never as root
([dev/start.sh](dev/start.sh)). This is what Laravel Sail does. The php image documents another
way, [running as an arbitrary user](https://github.com/docker-library/docs/blob/master/php/content.md#running-as-an-arbitrary-user)
(`user: "<uid>:<gid>"`); it leaves the user without a name or home, which Composer and git over
SSH expect, so it is not used here. So the site can write its cache, storage and uploads, and you can
edit and delete everything it writes.

If you build your own setup on the same image, do the same. Two things that look right do not
work:

- Mounting the checkout and leaving Apache as `www-data` (uid 33): the site cannot write
  `assets/cache` or `core/storage`, and the manager login silently returns to the login form.
- `APACHE_RUN_USER=#1000`: without a user of that uid in the image, Apache fails to switch
  (`AH02155`) and its workers keep running as **root**.

### Troubleshooting

- **`composer install` fails with `roave/security-advisories ... conflicts with php`**: the PHP of
  the runtime image is older than a security release the project requires. `.github/docker/evo-docker up`
  builds with `--pull`; with plain compose, run `docker compose build --pull`.
- **`core/composer.lock` or `core/vendor` changed after installing**: the CLI installer runs
  `composer update` unless it gets `--skipComposer=y`, which `.github/docker/evo-docker install` passes
  after a `composer install` from the lock. If you run `install/cli-install.php` yourself on a
  checkout, pass it too; `git checkout core/composer.lock` (and `core/vendor` on 3.5.x) undoes it.
- **On 3.5.x, `git status` lists files in `core/vendor/composer/`**: 3.5.x keeps `core/vendor` in
  the repository without the development packages, and `composer install` adds them. Leave those
  files out of your commits.
- **Port already in use**: set `EVO_HTTP_PORT` / `EVO_DB_PORT`.
- **Links in console output and scheduled tasks point to `http://localhost/`**: set
  `EVO_SITE_URL=http://localhost:8080/` in `core/custom/.env`.
- **Start over**: `.github/docker/evo-docker down -v`, delete `core/.install`, `install.session.php` and
  `core/config/database/connections/default.php` (all ignored by git), then `up` and `install` again.

## Other Docker files here

| Path | Used by |
|---|---|
| `apache/`, `nginx/`, `frankenphp/` | Runtime images: PHP and a web server, no CMS. The base of everything else. |
| `Dockerfile`, `entrypoint.sh` | The published image: a runtime plus an installed site (`build.yml`). |
| `ci/` | Databases for the CI install and upgrade jobs (`ci.yml`, `upgrade.yml`). |
| `cluster/` | Two nodes behind a balancer, on demand (`cluster.yml`); see its README. |
| `dev/` | The development environment above. |
