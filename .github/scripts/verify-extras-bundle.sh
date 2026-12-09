#!/usr/bin/env bash
set -euo pipefail

work=$(mktemp -d)
tar -xzf "$1" -C "$work"
cd "$work/install"
php cli-install.php --typeInstall=1 --databaseType=sqlite --database=evolution \
    --tablePrefix=evo_ --cmsAdmin=admin --cmsAdminEmail=admin@example.test \
    --cmsPassword=OfflineBundleTest2026 --language=en --removeInstall=n --skipComposer=y < /dev/null
cd ../core
php artisan package:discover
php "$(dirname "$0")/verify-extras-publish.php"
php artisan migrate --force
