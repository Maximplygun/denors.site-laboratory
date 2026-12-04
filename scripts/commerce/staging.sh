#!/usr/bin/env bash
# Run locally in Git Bash, after committing all changes.
set -Eeuo pipefail
repo=$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)
cd "$repo"
php tests/cart.php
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
/opt/php83/bin/php scripts/commerce/setup.php
/opt/php83/bin/php tests/cart.php
/opt/php83/bin/php tests/cart-database.php
/opt/php83/bin/php scripts/import/configure-staging.php commerce
REMOTE
bash tests/http-staging.sh
for path in /cart/ /checkout/; do
    status=$(curl -q --noproxy '*' --connect-timeout 10 --max-time 30 -sS -o /dev/null -w '%{http_code}' "https://denors.site-laboratory.ru$path")
    if [[ "$path" == /cart/ ]]; then [[ "$status" == 200 ]]; else [[ "$status" == 303 ]]; fi
done
echo 'Staging test cart enabled. Catalog preserved. Production unchanged.'
