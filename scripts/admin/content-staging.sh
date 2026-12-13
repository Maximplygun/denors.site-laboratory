#!/usr/bin/env bash
# Git Bash. Fixed staging; no content is created/published by this script.
set -Eeuo pipefail
repo=$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)
cd "$repo"
php tests/content-blocks.php
bash scripts/admin/catalog-staging.sh
ssh -4 -o IdentitiesOnly=yes -o StrictHostKeyChecking=yes -o ConnectTimeout=20 -i "$HOME/.ssh/denors_timeweb" ci11012@vh310.timeweb.ru 'bash -s' <<'REMOTE'
set -Eeuo pipefail
root=/home/c/ci11012/denors.site-laboratory.ru
exec 9>"$root/.deploy/lock"
flock -n 9 || { echo 'Deployment/import already running.' >&2; exit 1; }
public=$(readlink -f "$root/public_html")
release=${public%/public}
[[ "$release" == "$root/releases/"* ]]
cd "$release"
/opt/php83/bin/php scripts/admin/content-setup.php
/opt/php83/bin/php tests/content-blocks.php
/opt/php83/bin/php tests/admin-content-readonly.php
/opt/php83/bin/php scripts/import/configure-staging.php admin-content
REMOTE
code=$(curl -q --noproxy '*' --connect-timeout 10 --max-time 30 -sS -o /dev/null -w '%{http_code}' https://denors.site-laboratory.ru/admin/content/)
[[ "$code" == 303 ]]
echo 'Staging content editor enabled. Guest access protected. No content published; production unchanged.'
