#!/usr/bin/env bash
# Serves ht.access (as the root .htaccess, with the shipped per-directory .htaccess files) in a
# stock Apache and ng.inx in a stock nginx, and asks both for the paths below. Where the tree has
# worker.Caddyfile, a stock FrankenPHP is asked too. Unit tests only read the rules; this is what the
# servers make of them.
#
#   .github/docker/server-rules/check.sh               # CI
#   DOCKER=docker.exe .github/docker/server-rules/check.sh
#
# Each probe file holds its own marker. "served" means 200 with that marker; "closed" means any
# other status and no marker. nginx answers a closed path with error_page -> index.php, which has
# no PHP backend here, so its status is a 5xx rather than the 404 a live site shows. "cms" means the
# front controller got the path: its marker, or for nginx the query it would have been called with.
set -euo pipefail
# Git Bash would rewrite arguments such as -subj /CN=... into Windows paths.
export MSYS_NO_PATHCONV=1

DOCKER=${DOCKER:-docker}
HTTPD_IMAGE=${HTTPD_IMAGE:-httpd:2.4}
NGINX_IMAGE=${NGINX_IMAGE:-nginx:1.27-alpine}
FRANKENPHP_IMAGE=${FRANKENPHP_IMAGE:-dunglas/frankenphp:php8.4}
ROOT=$(cd "$(dirname "$0")/../../.." && pwd)
NAME=evo-server-rules-$$
DOMAIN=example.test
WORK=$(mktemp -d)

cleanup() {
    "$DOCKER" rm -f "$NAME-apache" "$NAME-nginx" "$NAME-frankenphp" > /dev/null 2>&1 || true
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
)
# OAuth discovery documents: a file is served as JSON, without one the CMS answers.
json=(
    .well-known/oauth-probe
    .well-known/oauth-protected-resource/probe/file
)
cms=(
    .well-known/oauth-authorization-server
    .well-known/oauth-protected-resource/mcp/content
)
# Everything else there is static.
served+=(.well-known/security.txt .well-known/acme-challenge/Ab-9_x)
nginx_closed=(.well-known/oauth-probe.php .well-known/oauth-probe.sql .well-known/oauth-dir/.env)

site=$WORK/site
mkdir -p "$site"
# The shipped files of the closed areas (.htaccess, index.html, siteManager.php) take part as on a site.
(cd "$ROOT" && tar -cf - assets/cache assets/backup assets/export assets/import) | tar -C "$site" -xf -
cp "$ROOT/ht.access" "$site/.htaccess"
for path in "${served[@]}" "${closed[@]}" "${json[@]}" "${nginx_closed[@]}"; do
    mkdir -p "$site/$(dirname "$path")"
    printf 'EVO-PROBE:%s\n' "$path" > "$site/$path"
done
# Apache has no PHP here and sends the source, marker included; FrankenPHP runs it as a worker.
cat > "$site/index.php" <<'PHP'
<?php while (frankenphp_handle_request(static function () { echo 'EVO-PROBE:index.php'; })) {}
PHP

(cd "$WORK" && openssl req -x509 -newkey rsa:2048 -nodes -days 1 -subj "/CN=$DOMAIN" \
    -keyout site.key -out site.crt > /dev/null 2>&1)
sed -e "s|{domain_path}|srv/site|g" \
    -e "s|{log_path}|var/log/nginx|g" \
    -e "s|{ssl_cert}|etc/nginx/site.crt|g" \
    -e "s|{ssl_key}|etc/nginx/site.key|g" \
    -e "s|{php_backend}|127.0.0.1:9000|g" \
    -e "s|{public_path}|srv/site|g" \
    -e "s|{domain}|$DOMAIN|g" \
    -e 's|^    add_header X-Frame-Options .*|&\n    add_header X-Evo-Query "$args" always;|' \
    "$ROOT/ng.inx" > "$WORK/site.conf"

# Files go in through stdin, so the script needs no bind mount and runs the same from Git Bash.
put_tree() { (cd "$site" && tar -cf - .) | "$DOCKER" exec -i "$1" sh -c "mkdir -p '$2' && tar -C '$2' -xf -"; }
put_file() { "$DOCKER" exec -i "$1" sh -c "cat > '$2'" < "$3"; }

"$DOCKER" run -d --name "$NAME-apache" -p 127.0.0.1::80 "$HTTPD_IMAGE" > /dev/null
put_tree "$NAME-apache" /usr/local/apache2/htdocs
"$DOCKER" exec "$NAME-apache" sh -c '
    sed -i -e "s/^#\(LoadModule rewrite_module\)/\1/" -e "s/AllowOverride None/AllowOverride All/" conf/httpd.conf &&
    httpd -t && httpd -k graceful'

"$DOCKER" run -d --name "$NAME-nginx" -p 127.0.0.1::443 "$NGINX_IMAGE" > /dev/null
put_tree "$NAME-nginx" /srv/site
put_file "$NAME-nginx" /etc/nginx/site.crt "$WORK/site.crt"
put_file "$NAME-nginx" /etc/nginx/site.key "$WORK/site.key"
put_file "$NAME-nginx" /etc/nginx/conf.d/default.conf "$WORK/site.conf"
"$DOCKER" exec "$NAME-nginx" sh -c 'nginx -t -q && nginx -s reload'

frankenphp_port=
if [ -f "$ROOT/.github/docker/worker.Caddyfile" ]; then
    "$DOCKER" create --name "$NAME-frankenphp" -p 127.0.0.1::80 "$FRANKENPHP_IMAGE" \
        --config /etc/evo-worker.Caddyfile --adapter caddyfile > /dev/null
    tar -C "$ROOT/.github/docker" --transform 's|^|etc/evo-|' -cf - worker.Caddyfile | "$DOCKER" cp - "$NAME-frankenphp:/"
    tar -C "$site" --transform 's|^\.|var/www/html|' -cf - . | "$DOCKER" cp - "$NAME-frankenphp:/"
    "$DOCKER" start "$NAME-frankenphp" > /dev/null
    frankenphp_port=$("$DOCKER" port "$NAME-frankenphp" 80/tcp | head -n1 | sed 's/.*://')
fi

apache_port=$("$DOCKER" port "$NAME-apache" 80/tcp | head -n1 | sed 's/.*://')
nginx_port=$("$DOCKER" port "$NAME-nginx" 443/tcp | head -n1 | sed 's/.*://')
sleep 2

failures=0
probe() { # server url path expectation
    local body status type query
    body=$(curl -sk --max-time 10 -w '\n%header{x-evo-query}\n%{content_type}\n%{http_code}' $1 "$2/$3" || true)
    status=${body##*$'\n'} body=${body%$'\n'*}
    type=${body##*$'\n'} body=${body%$'\n'*}
    query=${body##*$'\n'}
    if [ "$4" = served ] && [ "$status" = 200 ] && [[ "$body" == *"EVO-PROBE:$3"* ]]; then
        result=ok
    elif [ "$4" = json ] && [ "$status" = 200 ] && [[ "$type" == application/json* ]] && [[ "$body" == *"EVO-PROBE:$3"* ]]; then
        result=ok
    elif [ "$4" = cms ] && { [[ "$body" == *"EVO-PROBE:index.php"* ]] || [[ "$query" == "q=/$3&"* ]]; }; then
        result=ok
    elif [ "$4" = closed ] && [ "$status" != 200 ] && [[ "$body" != *"EVO-PROBE:"* ]]; then
        result=ok
    else
        result=FAIL
        failures=$((failures + 1))
    fi
    printf '%-4s %-10s %-6s %s %s\n' "$result" "$5" "$4" "$status" "/$3"
}

probe_all() { # path expectation
    probe "" "http://127.0.0.1:$apache_port" "$1" "$2" apache
    probe_nginx "$1" "$2"
    if [ -n "$frankenphp_port" ]; then
        probe "" "http://127.0.0.1:$frankenphp_port" "$1" "$2" frankenphp
    fi
}
probe_nginx() { probe "--resolve $DOMAIN:$nginx_port:127.0.0.1" "https://$DOMAIN:$nginx_port" "$1" "$2" nginx; }

for path in "${served[@]}"; do probe_all "$path" served; done
for path in "${json[@]}"; do probe_all "$path" json; done
for path in "${cms[@]}"; do probe_all "$path" cms; done
for path in "${closed[@]}"; do probe_all "$path" closed; done
for path in "${nginx_closed[@]}"; do probe_nginx "$path" closed; done

if [ "$failures" -gt 0 ]; then
    echo "$failures probe(s) failed" >&2
    "$DOCKER" logs "$NAME-apache" 2>&1 | tail -n 20 >&2
    "$DOCKER" logs "$NAME-nginx" 2>&1 | tail -n 20 >&2
    [ -z "$frankenphp_port" ] || "$DOCKER" logs "$NAME-frankenphp" 2>&1 | tail -n 20 >&2
    exit 1
fi
echo "All probes passed."
