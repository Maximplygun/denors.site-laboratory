#!/usr/bin/env bash
# LOCAL Git Bash: code delivery, private payload, immutable media, transactional import.
set -Eeuo pipefail
repo=$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)
cd "$repo"
[[ -f storage/import/products.json && -f storage/import/images.json ]]
[[ -d public/wp-content/uploads ]]
php tests/import.php
# Existing workflow supplies SSH, checksum, lint, tests, smoke and rollback for code.
bash scripts/deploy/staging.sh
configure=
[[ "${1:-}" != --configure ]] || configure=--force
host=ci11012@vh310.timeweb.ru
root=/home/c/ci11012/denors.site-laboratory.ru
job="$(date -u +%Y%m%dT%H%M%SZ)-$$"
options=(-4 -o IdentitiesOnly=yes -o StrictHostKeyChecking=yes -o ConnectTimeout=20 -i "$HOME/.ssh/denors_timeweb")
ssh "${options[@]}" "$host" "umask 077; mkdir -p '$root/storage/import' '$root/shared/wordpress-uploads' '$root/.deploy/incoming/import-$job'"
scp "${options[@]}" storage/import/products.json "$host:$root/.deploy/incoming/import-$job/products.json"
scp "${options[@]}" storage/import/images.json "$host:$root/.deploy/incoming/import-$job/images.json"
media_packages=(storage/import/products.json)
if [[ -f storage/import/categories.json ]]; then
    scp "${options[@]}" storage/import/categories.json "$host:$root/.deploy/incoming/import-$job/categories.json"
    media_packages+=(storage/import/categories.json)
fi
# Never replace unrelated server files. load.php verifies every successful image checksum.
media_list=$(mktemp)
trap 'rm -f -- "$media_list"' EXIT
php scripts/import/media-paths.php "${media_packages[@]}" > "$media_list"
tar -cf - -C public/wp-content/uploads --null -T "$media_list" | ssh "${options[@]}" "$host" "tar -xf - -C '$root/shared/wordpress-uploads' --no-same-owner --skip-old-files"
ssh -tt "${options[@]}" "$host" "public=\$(readlink -f '$root/public_html'); bash \"\${public%/public}/scripts/import/configure-staging.sh\" '$configure'"
ssh "${options[@]}" "$host" "bash -s -- '$job'" <<'REMOTE'
set -Eeuo pipefail
root=/home/c/ci11012/denors.site-laboratory.ru
job=${1:?Import job required}
[[ "$job" =~ ^[0-9]{8}T[0-9]{6}Z-[0-9]+$ ]]
exec 9>"$root/.deploy/lock"
flock -n 9 || { echo 'Deployment/import already running.' >&2; exit 1; }
public=$(readlink -f "$root/public_html")
release=${public%/public}
[[ "$release" == "$root/releases/"* ]]
if [[ -f "$root/storage/import/products.json" ]]; then cp -p "$root/storage/import/products.json" "$root/storage/import/products.before-$job.json"; fi
if [[ -f "$root/storage/import/images.json" ]]; then cp -p "$root/storage/import/images.json" "$root/storage/import/images.before-$job.json"; fi
mv "$root/.deploy/incoming/import-$job/products.json" "$root/storage/import/products.json"
mv "$root/.deploy/incoming/import-$job/images.json" "$root/storage/import/images.json"
with_categories=false
if [[ -f "$root/.deploy/incoming/import-$job/categories.json" ]]; then
    if [[ -f "$root/storage/import/categories.json" ]]; then cp -p "$root/storage/import/categories.json" "$root/storage/import/categories.before-$job.json"; fi
    mv "$root/.deploy/incoming/import-$job/categories.json" "$root/storage/import/categories.json"
    with_categories=true
fi
cd "$release"
/opt/php83/bin/php scripts/import/load.php --init-schema
/opt/php83/bin/php scripts/import/load.php --apply
if [[ "$with_categories" == true ]]; then
    /opt/php83/bin/php scripts/import/load-categories.php --init-schema
    /opt/php83/bin/php scripts/import/load-categories.php --apply
    /opt/php83/bin/php tests/categories.php
    /opt/php83/bin/php tests/category-database.php
fi
/opt/php83/bin/php tests/import-database.php
/opt/php83/bin/php scripts/import/configure-staging.php enable
REMOTE
bash tests/http-staging.sh
for path in /shop/ /product/akkumulyator-12-v-2-2-ach/; do
    status=$(curl -q --noproxy '*' --connect-timeout 10 --max-time 30 -sS -o /dev/null -w '%{http_code}' "https://denors.site-laboratory.ru$path")
    [[ "$status" == 200 ]] || { printf 'Catalog HTTP check failed: %s (%s)\n' "$path" "$status" >&2; exit 1; }
done
printf 'Staging catalog imported and HTTP checked. Production unchanged.\n'
