#!/usr/bin/env bash
# LOCAL Git Bash; category data only. Product tables are never written.
set -Eeuo pipefail
repo=$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)
cd "$repo"
[[ -f storage/import/categories.json && -f storage/import/images.json ]]
php tests/categories.php
bash scripts/deploy/staging.sh
host=ci11012@vh310.timeweb.ru
root=/home/c/ci11012/denors.site-laboratory.ru
job="$(date -u +%Y%m%dT%H%M%SZ)-$$"
options=(-4 -o IdentitiesOnly=yes -o StrictHostKeyChecking=yes -o ConnectTimeout=20 -i "$HOME/.ssh/denors_timeweb")
ssh "${options[@]}" "$host" "umask 077; mkdir -p '$root/storage/import' '$root/shared/wordpress-uploads' '$root/.deploy/incoming/categories-$job'"
scp "${options[@]}" storage/import/categories.json "$host:$root/.deploy/incoming/categories-$job/categories.json"
scp "${options[@]}" storage/import/images.json "$host:$root/.deploy/incoming/categories-$job/images.json"
media_list=$(mktemp)
trap 'rm -f -- "$media_list"' EXIT
php scripts/import/media-paths.php storage/import/categories.json > "$media_list"
tar -cf - -C public/wp-content/uploads --null -T "$media_list" | ssh "${options[@]}" "$host" "tar -xf - -C '$root/shared/wordpress-uploads' --no-same-owner --skip-old-files"
ssh -tt "${options[@]}" "$host" "public=\$(readlink -f '$root/public_html'); bash \"\${public%/public}/scripts/import/configure-staging.sh\""
ssh "${options[@]}" "$host" "bash -s -- '$job'" <<'REMOTE'
set -Eeuo pipefail
root=/home/c/ci11012/denors.site-laboratory.ru
job=${1:?Category job required}
[[ "$job" =~ ^[0-9]{8}T[0-9]{6}Z-[0-9]+$ ]]
exec 9>"$root/.deploy/lock"
flock -n 9 || { echo 'Deployment/import already running.' >&2; exit 1; }
public=$(readlink -f "$root/public_html")
release=${public%/public}
[[ "$release" == "$root/releases/"* ]]
for name in categories images; do
    if [[ -f "$root/storage/import/$name.json" ]]; then cp -p "$root/storage/import/$name.json" "$root/storage/import/$name.before-categories-$job.json"; fi
    mv "$root/.deploy/incoming/categories-$job/$name.json" "$root/storage/import/$name.json"
done
cd "$release"
/opt/php83/bin/php scripts/import/load-categories.php --init-schema
/opt/php83/bin/php scripts/import/load-categories.php --apply
/opt/php83/bin/php tests/categories.php
/opt/php83/bin/php tests/category-database.php
/opt/php83/bin/php tests/import-database.php
REMOTE
bash tests/http-staging.sh
category_path=$(php -r 'require "bootstrap/autoload.php"; $p=json_decode(file_get_contents("storage/import/categories.json"),true,flags:JSON_THROW_ON_ERROR); echo \Denors\Catalog\CategoryLink::href($p["categories"][0]);')
[[ "$category_path" == /* && "$category_path" != //* ]]
status=$(curl -q --noproxy '*' --connect-timeout 10 --max-time 30 -sS -o /dev/null -w '%{http_code}' "https://denors.site-laboratory.ru$category_path")
[[ "$status" == 200 ]] || { echo 'Category HTTP smoke failed.' >&2; exit 1; }
printf 'Staging categories imported and checked. Product data preserved. Production unchanged.\n'
