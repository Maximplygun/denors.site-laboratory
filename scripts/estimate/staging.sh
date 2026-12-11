#!/usr/bin/env bash
# Local Git Bash. Only the fixed Timeweb staging; no production, import or real mail.
set -Eeuo pipefail
repo=$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)
cd "$repo"
php tests/day15.php
bash scripts/deploy/staging.sh
options=(-4 -o IdentitiesOnly=yes -o StrictHostKeyChecking=yes -o ConnectTimeout=20 -i "$HOME/.ssh/denors_timeweb")
ssh "${options[@]}" ci11012@vh310.timeweb.ru 'bash -s' <<'REMOTE'
set -Eeuo pipefail
root=/home/c/ci11012/denors.site-laboratory.ru
exec 9>"$root/.deploy/lock"
flock -n 9 || { echo 'Deployment/import already running.' >&2; exit 1; }
public=$(readlink -f "$root/public_html")
release=${public%/public}
[[ "$release" == "$root/releases/"* ]]
cd "$release"
/opt/php83/bin/php scripts/estimate/setup.php
/opt/php83/bin/php tests/day15.php
/opt/php83/bin/php tests/cart-database.php
/opt/php83/bin/php tests/estimate-database.php
/opt/php83/bin/php scripts/import/configure-staging.php estimates
REMOTE
bash tests/http-staging.sh
bash tests/http-blog-staging.sh
code=$(curl -q --noproxy '*' --connect-timeout 10 --max-time 30 -sS -o /dev/null -w '%{http_code}' https://denors.site-laboratory.ru/estimate/)
[[ "$code" == 200 ]]
echo 'Staging test estimates enabled. Cart/catalog preserved. No real mail. Production unchanged.'
