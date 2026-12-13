#!/usr/bin/env bash
# Local Git Bash. Fixed staging; no sample PII or public changes are created.
set -Eeuo pipefail
repo=$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)
cd "$repo"
php tests/admin-requests.php
bash scripts/admin/content-staging.sh
ssh -4 -o IdentitiesOnly=yes -o StrictHostKeyChecking=yes -o ConnectTimeout=20 -i "$HOME/.ssh/denors_timeweb" ci11012@vh310.timeweb.ru 'bash -s' <<'REMOTE'
set -Eeuo pipefail
root=/home/c/ci11012/denors.site-laboratory.ru
exec 9>"$root/.deploy/lock"
flock -n 9 || { echo 'Deployment/import already running.' >&2; exit 1; }
public=$(readlink -f "$root/public_html")
release=${public%/public}
[[ "$release" == "$root/releases/"* ]]
cd "$release"
/opt/php83/bin/php scripts/admin/requests-setup.php
/opt/php83/bin/php tests/admin-requests-readonly.php
/opt/php83/bin/php scripts/import/configure-staging.php admin-requests
REMOTE
for path in requests contact-settings; do
    code=$(curl -q --noproxy '*' --connect-timeout 10 --max-time 30 -sS -o /dev/null -w '%{http_code}' "https://denors.site-laboratory.ru/admin/$path/")
    [[ "$code" == 303 ]]
done
echo 'Staging request desk enabled. Guest access protected; no mail sent. Production unchanged.'
