#!/usr/bin/env bash
set -Eeuo pipefail
release=$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)
php=/opt/php83/bin/php
if [[ "${1:-}" == --force ]] || ! "$php" "$release/scripts/import/configure-staging.php" check; then
    IFS= read -rsp 'Password for staging DB ci11012_denorstg: ' DENORS_DB_PASSWORD
    printf '\n'
    export DENORS_DB_PASSWORD
    "$php" "$release/scripts/import/configure-staging.php" write
    unset DENORS_DB_PASSWORD
fi
