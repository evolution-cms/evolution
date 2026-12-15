# Runs the pre-installed sqlite build produced by .github/workflows/build.yml.
#
# The base image is built from evolution-cms/salo2 runtimes/<php version> (Salo
# is the Evolution CMS flavour of Laravel Sail): php:<version>-apache with gd,
# zip, pdo and mod_rewrite. sqlite3/pdo_sqlite come enabled in the official php
# images. The FrankenPHP base is built from ./frankenphp instead.
# The workflow builds every runtime .github/scripts/php-versions.sh lists
# for the tree (8.3 too below CMS 3.6) and overrides BASE_IMAGE per leg.
ARG BASE_IMAGE=evo-salo-runtime:8.4
FROM ${BASE_IMAGE}

COPY build/ /var/www/html/
COPY .github/docker/entrypoint.sh /usr/local/bin/evo-entrypoint
COPY .github/docker/worker.Caddyfile /etc/evo/worker.Caddyfile

# Friendly URLs: the repository ships the Apache rules as ht.access. The nginx
# and FrankenPHP bases carry their own rules, and a2enmod exists only on the
# apache ones — hence the probe rather than an ARG.
RUN if [ -f /var/www/html/ht.access ] && [ ! -f /var/www/html/.htaccess ]; then \
        cp /var/www/html/ht.access /var/www/html/.htaccess; \
    fi \
    && if command -v a2enmod > /dev/null 2>&1; then a2enmod rewrite; fi \
    && chown -R www-data:www-data /var/www/html \
    && chmod +x /usr/local/bin/evo-entrypoint

EXPOSE 80

# The scheduler runs inside the container next to the web server; see the
# script for why, and for the EVO_SCHEDULER=0 escape hatch.
ENTRYPOINT ["evo-entrypoint"]
