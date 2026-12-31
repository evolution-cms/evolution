#!/bin/sh
# Entry point of the development containers (compose.yml next to this file).
#
# The checkout is mounted from the host, so the site has to run as the owner of
# those files: www-data takes the uid and gid of EVO_UID / EVO_GID, and Apache,
# the scheduler and every `.github/docker/evo-docker` command run as www-data, never as
# root. (APACHE_RUN_USER=#<uid> is no substitute: without a passwd entry for
# the uid, Apache fails to switch and its workers stay root.)
set -e

uid=${EVO_UID:-1000}
gid=${EVO_GID:-1000}
app=/var/www/html

if [ "$uid" = 0 ] || [ "$gid" = 0 ]; then
    echo "[evo-dev] EVO_UID / EVO_GID is 0: refusing to run the site as root." >&2
    echo "[evo-dev] Set them to the owner of the checkout, e.g. EVO_UID=\$(id -u) EVO_GID=\$(id -g)." >&2
    exit 1
fi

if [ "$(id -g www-data)" != "$gid" ]; then
    groupmod -o -g "$gid" www-data
fi
if [ "$(id -u www-data)" != "$uid" ]; then
    usermod -o -u "$uid" -g "$gid" www-data
fi
# A home of its own for Composer's cache and shell history, outside the checkout.
if [ ! -d /home/www-data ]; then
    mkdir -p /home/www-data
fi
chown "$uid:$gid" /home/www-data
usermod -d /home/www-data www-data 2> /dev/null || true

# setpriv changes the user but not HOME; give the site user its own.
export HOME=/home/www-data

as_site() {
    setpriv --reuid=www-data --regid=www-data --init-groups -- "$@"
}

case "${1:-web}" in
    web)
        # The repository ships the Apache rules as ht.access: friendly URLs, and
        # no access to dotfiles (.git), core/, dumps and logs. Put them in place
        # as the published image does, keeping a .htaccess of your own (ignored
        # by git either way).
        if [ -f "$app/ht.access" ] && [ ! -e "$app/.htaccess" ]; then
            as_site cp "$app/ht.access" "$app/.htaccess"
        elif [ -f "$app/ht.access" ] && ! cmp -s "$app/ht.access" "$app/.htaccess"; then
            echo "[evo-dev] .htaccess differs from ht.access; delete it to take the shipped rules again." >&2
        fi
        exec apache2-foreground
        ;;
    scheduler)
        # The manager queues package installs, updates and backups as system
        # tasks for `artisan schedule:work`. Wait until the site is installed,
        # and restart the scheduler if it stops.
        cd "$app"
        while true; do
            if [ -f core/.install ] && [ -f core/vendor/autoload.php ]; then
                as_site php core/artisan schedule:work || true
                echo "[evo-dev] scheduler stopped; restarting in 5s" >&2
            fi
            sleep 5
        done
        ;;
    *)
        cd "$app"
        exec setpriv --reuid=www-data --regid=www-data --init-groups -- "$@"
        ;;
esac
