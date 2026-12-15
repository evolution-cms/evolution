#!/usr/bin/env bash
# Serves ht.access (as the root .htaccess, with the shipped per-directory .htaccess files) in a
# stock Apache and ng.inx in a stock nginx, and asks both for the paths below. The configurations of
# the Docker images are asked too: nginx/nginx.conf, frankenphp/Caddyfile and, where the tree has it,
# worker.Caddyfile. Unit tests only read the rules; this is what the servers make of them.
#
#   .github/docker/server-rules/check.sh               # CI
#   DOCKER=docker.exe .github/docker/server-rules/check.sh
#
# Each probe file holds its own marker. "served" means 200 with that marker; "closed" means any
# other status and no marker. "json" means served as application/json. "cms" means there is no such
# file and the front controller, a stand-in for a package's route, answered 200 with its JSON.
# "manager" means the same for the front controller of the manager.
set -euo pipefail
# Git Bash would rewrite arguments such as -subj /CN=... into Windows paths.
export MSYS_NO_PATHCONV=1

DOCKER=${DOCKER:-docker}
HTTPD_IMAGE=${HTTPD_IMAGE:-httpd:2.4}
NGINX_IMAGE=${NGINX_IMAGE:-nginx:1.27-alpine}
PHP_IMAGE=${PHP_IMAGE:-php:8.4-fpm-alpine}
FRANKENPHP_IMAGE=${FRANKENPHP_IMAGE:-dunglas/frankenphp:php8.4}
ROOT=$(cd "$(dirname "$0")/../../.." && pwd)
NAME=evo-server-rules-$$
DOMAIN=example.test
WORK=$(mktemp -d)

cleanup() {
    "$DOCKER" rm -f "$NAME-apache" "$NAME-nginx" "$NAME-image-nginx" "$NAME-php" "$NAME-frankenphp" "$NAME-worker" > /dev/null 2>&1 || true
    "$DOCKER" network rm "$NAME" > /dev/null 2>&1 || true
    rm -rf "${WORK:?}"
}
trap cleanup EXIT

served=(
    assets/images/probe.png                                  # a public image, the servers work
    assets/cache/images/probe-100x-abc.png                   # phpThumb
    assets/cache/images/demo/photo-320x200-fd5.jpg           # phpThumb, a subfolder
    assets/cache/images/demo/photo-320x200-fd5.jpg.webp      # phpThumb's WebP copy
    assets/cache/images/sgallery/asr16/photo-crop-240x120.webp # sGallery 2.x public thumbnail
)
closed=(
    assets/cache/asr16/photo-crop-240x120.webp               # sGallery 1.x default folder
    assets/cache/store/install/probe.png                     # an unrelated cache folder
    assets/cache/images-old/probe.png                        # a folder that only starts like images
    assets/cache/probe.png                                   # straight in the cache
    assets/cache/siteManager.php
    assets/cache/siteCache.idx.php
    assets/cache/images/probe.php
    assets/cache/images/probe.png.php
    assets/cache/images/probe.svg
    assets/cache/images/probe.html
    assets/cache/images/.hidden/probe.png
    assets/backup/probe.png
    assets/export/probe.png
    assets/import/probe.png
    core/probe.png
    core/database/probe.sqlite
    core/custom/.env
    core/storage/logs/probe.log
    composer.json
    assets/backup/probe.sql
    assets/backup/probe.sql.gz
    assets/files/probe.php
    views/probe.blade.php
    probe.sql.gz
)
# The same files under another spelling of the path.
evasions=(
    //core/database/probe.sqlite
    /./core/database/probe.sqlite
    /assets/../core/database/probe.sqlite
    /%63ore/database/probe.sqlite
    /core%2fdatabase/probe.sqlite
    /core/database/probe.sqlite/
    /core/database/probe.sqlite?q=assets/images/probe.png
    /index.php/../core/database/probe.sqlite
    //assets//backup/probe.sql
    /probe.sql%2egz
    /probe.sql.gz/
)
# OAuth discovery documents: a file is served as JSON, without one the CMS answers.
json=(
    .well-known/oauth-probe
    .well-known/oauth-protected-resource/probe/file
    .well-known/oauth-protected-resource/api/v1.2/mcp        # a dot inside the path
    .well-known/oauth-protected-resource/api/v1.2.js         # and one that looks like an extension
)
cms=(
    .well-known/oauth-authorization-server
    .well-known/oauth-protected-resource/mcp/content
    .well-known/oauth-protected-resource/api/v2.0/mcp
)
# Addresses below /manager/ that are no file belong to the manager, never to the site.
manager=(
    manager/evo-probe
    manager/evo-probe/script
)
# Everything else there is static.
served+=(.well-known/security.txt .well-known/acme-challenge/Ab-9_x)
# ht.access leaves these to the server, the other configurations refuse them.
closed_but_apache=(
    .well-known/oauth-probe.php
    .well-known/oauth-probe.sql
    .well-known/oauth-dir/.env
    .well-known/.git/config
)

site=$WORK/site
mkdir -p "$site"
# The shipped files of the closed areas (.htaccess, index.html, siteManager.php) take part as on a site.
(cd "$ROOT" && tar -cf - assets/cache assets/backup assets/export assets/import manager/.htaccess) | tar -C "$site" -xf -
cp "$ROOT/ht.access" "$site/.htaccess"
for path in "${served[@]}" "${closed[@]}" "${json[@]}" "${closed_but_apache[@]}"; do
    mkdir -p "$site/$(dirname "$path")"
    printf 'EVO-PROBE:%s\n' "$path" > "$site/$path"
done
cat > "$site/manager/index.php" <<'PHP'
<?php
header('Content-Type: application/json');
echo json_encode(['manager' => strtok($_SERVER['REQUEST_URI'], '?')], JSON_UNESCAPED_SLASHES);
PHP
cat > "$site/index.php" <<'PHP'
<?php
$answer = static function (): void {
    $path = strtok($_SERVER['REQUEST_URI'], '?');
    if (preg_match('#^/\.well-known/oauth-(authorization-server|protected-resource/(mcp/content|api/v2\.0/mcp))$#', $path)) {
        header('Content-Type: application/json');
        echo json_encode(['cms' => $path], JSON_UNESCAPED_SLASHES);
        return;
    }
    http_response_code(404);
};
if ($_SERVER['FRANKENPHP_WORKER'] ?? false) {
    while (frankenphp_handle_request($answer)) {
    }
} else {
    $answer();
}
PHP

(cd "$WORK" && openssl req -x509 -newkey rsa:2048 -nodes -days 1 -subj "/CN=$DOMAIN" \
    -keyout site.key -out site.crt > /dev/null 2>&1)
sed -e "s|{domain_path}|srv/site|g" \
    -e "s|{log_path}|var/log/nginx|g" \
    -e "s|{ssl_cert}|etc/nginx/site.crt|g" \
    -e "s|{ssl_key}|etc/nginx/site.key|g" \
    -e "s|{php_backend}|$NAME-php:9000|g" \
    -e "s|{public_path}|srv/site|g" \
    -e "s|{domain}|$DOMAIN|g" \
    "$ROOT/ng.inx" > "$WORK/site.conf"

# Files go in through stdin, so the script needs no bind mount and runs the same from Git Bash.
put_tree() { (cd "$site" && tar -cf - .) | "$DOCKER" exec -i "$1" sh -c "mkdir -p '$2' && tar -C '$2' -xf -"; }
put_file() { "$DOCKER" exec -i "$1" sh -c "cat > '$2'" < "$3"; }

"$DOCKER" network create "$NAME" > /dev/null
"$DOCKER" run -d --name "$NAME-php" --network "$NAME" "$PHP_IMAGE" > /dev/null
put_tree "$NAME-php" /srv/site
put_tree "$NAME-php" /usr/local/apache2/htdocs
put_tree "$NAME-php" /var/www/html

"$DOCKER" run -d --name "$NAME-apache" --network "$NAME" -p 127.0.0.1::80 "$HTTPD_IMAGE" > /dev/null
put_tree "$NAME-apache" /usr/local/apache2/htdocs
"$DOCKER" exec -e PHP_BACKEND="$NAME-php:9000" "$NAME-apache" sh -c '
    sed -i -e "s/^#\(LoadModule \(rewrite\|proxy\|proxy_fcgi\)_module\)/\1/" -e "s/AllowOverride None/AllowOverride All/" conf/httpd.conf &&
    printf "<FilesMatch \"\\\\.php$\">\nSetHandler \"proxy:fcgi://%s\"\n</FilesMatch>\n" "$PHP_BACKEND" >> conf/httpd.conf &&
    httpd -t && httpd -k graceful'

"$DOCKER" run -d --name "$NAME-nginx" --network "$NAME" -p 127.0.0.1::443 "$NGINX_IMAGE" > /dev/null
put_tree "$NAME-nginx" /srv/site
put_file "$NAME-nginx" /etc/nginx/site.crt "$WORK/site.crt"
put_file "$NAME-nginx" /etc/nginx/site.key "$WORK/site.key"
put_file "$NAME-nginx" /etc/nginx/conf.d/default.conf "$WORK/site.conf"
"$DOCKER" exec "$NAME-nginx" sh -c 'nginx -t -q && nginx -s reload'

images=()     # the configurations of the Docker images
image_ports=()
sed "s|127.0.0.1:9000|$NAME-php:9000|" "$ROOT/.github/docker/nginx/nginx.conf" > "$WORK/image.conf"
"$DOCKER" run -d --name "$NAME-image-nginx" --network "$NAME" -p 127.0.0.1::80 "$NGINX_IMAGE" > /dev/null
put_tree "$NAME-image-nginx" /var/www/html
put_file "$NAME-image-nginx" /etc/nginx/conf.d/default.conf "$WORK/image.conf"
"$DOCKER" exec "$NAME-image-nginx" sh -c 'nginx -t -q && nginx -s reload'
images+=(image-nginx)
image_ports+=("$("$DOCKER" port "$NAME-image-nginx" 80/tcp | head -n1 | sed 's/.*://')")
start_frankenphp() { # name Caddyfile
    "$DOCKER" create --name "$NAME-$1" -p 127.0.0.1::80 "$FRANKENPHP_IMAGE" \
        --config /etc/evo.Caddyfile --adapter caddyfile > /dev/null
    cp "$2" "$WORK/evo.Caddyfile"
    tar -C "$WORK" --transform 's|^|etc/|' -cf - evo.Caddyfile | "$DOCKER" cp - "$NAME-$1:/"
    tar -C "$site" --transform 's|^\.|var/www/html|' -cf - . | "$DOCKER" cp - "$NAME-$1:/"
    "$DOCKER" start "$NAME-$1" > /dev/null
    images+=("$1")
    image_ports+=("$("$DOCKER" port "$NAME-$1" 80/tcp | head -n1 | sed 's/.*://')")
}
start_frankenphp frankenphp "$ROOT/.github/docker/frankenphp/Caddyfile"
if [ -f "$ROOT/.github/docker/worker.Caddyfile" ]; then
    start_frankenphp worker "$ROOT/.github/docker/worker.Caddyfile"
fi

apache_port=$("$DOCKER" port "$NAME-apache" 80/tcp | head -n1 | sed 's/.*://')
nginx_port=$("$DOCKER" port "$NAME-nginx" 443/tcp | head -n1 | sed 's/.*://')
sleep 2

failures=0
probe() { # server url path expectation
    local body status type
    body=$(curl -sk --path-as-is --max-time 10 -w '\n%{content_type}\n%{http_code}' $1 "$2/${3#/}" || true)
    status=${body##*$'\n'} body=${body%$'\n'*}
    type=${body##*$'\n'}
    if [ "$4" = served ] && [ "$status" = 200 ] && [[ "$body" == *"EVO-PROBE:$3"* ]]; then
        result=ok
    elif [ "$4" = json ] && [ "$status" = 200 ] && [[ "$type" == application/json* ]] && [[ "$body" == *"EVO-PROBE:$3"* ]]; then
        result=ok
    elif [ "$4" = cms ] && [ "$status" = 200 ] && [[ "$type" == application/json* ]] && [[ "$body" == "{\"cms\":\"/$3\"}"* ]]; then
        result=ok
    elif [ "$4" = manager ] && [ "$status" = 200 ] && [[ "$body" == "{\"manager\":\"/$3\"}"* ]]; then
        result=ok
    elif [ "$4" = closed ] && [ "$status" != 200 ] && [[ "$body" != *"EVO-PROBE:"* ]]; then
        result=ok
    else
        result=FAIL
        failures=$((failures + 1))
    fi
    printf '%-4s %-11s %-7s %s %s\n' "$result" "$5" "$4" "$status" "/${3#/}"
}

probe_all() { # path expectation
    probe "" "http://127.0.0.1:$apache_port" "$1" "$2" apache
    probe_others "$1" "$2"
}
probe_others() { # path expectation
    local i
    probe "--resolve $DOMAIN:$nginx_port:127.0.0.1" "https://$DOMAIN:$nginx_port" "$1" "$2" nginx
    for i in "${!images[@]}"; do
        probe "" "http://127.0.0.1:${image_ports[$i]}" "$1" "$2" "${images[$i]}"
    done
}

for path in "${served[@]}"; do probe_all "$path" served; done
for path in "${json[@]}"; do probe_all "$path" json; done
for path in "${cms[@]}"; do probe_all "$path" cms; done
for path in "${manager[@]}"; do probe_all "$path" manager; done
for path in "${closed[@]}" "${evasions[@]}"; do probe_all "$path" closed; done
for path in "${closed_but_apache[@]}"; do probe_others "$path" closed; done

if [ "$failures" -gt 0 ]; then
    echo "$failures probe(s) failed" >&2
    "$DOCKER" logs "$NAME-apache" 2>&1 | tail -n 20 >&2
    "$DOCKER" logs "$NAME-nginx" 2>&1 | tail -n 20 >&2
    for name in "${images[@]}"; do "$DOCKER" logs "$NAME-$name" 2>&1 | tail -n 20 >&2; done
    exit 1
fi
echo "All probes passed."
