#!/usr/bin/env bash
# Read-only exact-map checks. No production requests or catch-all redirect assumptions.
set -Eeuo pipefail
cd "$(dirname "${BASH_SOURCE[0]}")/.."
base=${1:-https://denors.site-laboratory.ru}
base=${base%/}
[[ "$base" == https://denors.site-laboratory.ru || "$base" =~ ^http://127\.0\.0\.1:[0-9]+$ ]] || exit 1
scratch=$(mktemp -d)
cleanup() {
    local status=$?
    trap - EXIT
    rm -f -- "$scratch/headers" "$scratch/body" "$scratch/map"
    rmdir -- "$scratch" || printf 'Could not remove temporary directory: %s\n' "$scratch" >&2
    exit "$status"
}
trap cleanup EXIT
fail() { printf 'FAIL: %s\n' "$1" >&2; exit 1; }
php -r 'foreach(require "config/blog-redirects.php" as $source=>$target)echo $source,"\t",$target,"\n";' > "$scratch/map"
# Close the map file before network work: Windows cannot remove an open input file.
mapfile -t redirect_rows < "$scratch/map"
[[ ${#redirect_rows[@]} -gt 0 ]] || fail 'Redirect map is empty.'
checks=0
for row in "${redirect_rows[@]}"; do
    IFS=$'\t' read -r source target <<< "$row"
    code=$(curl -q --noproxy '*' --connect-timeout 10 --max-time 30 -sS -D "$scratch/headers" -o "$scratch/body" -w '%{http_code}' "$base$source")
    [[ "$code" == 301 ]] || fail "GET $source expected 301, got $code"
    location=$(tr -d '\r' < "$scratch/headers" | sed -n 's/^[Ll][Oo][Cc][Aa][Tt][Ii][Oo][Nn]:[[:space:]]*//p')
    [[ "$location" == "$target" ]] || fail "GET $source expected Location $target, got $location"
    grep -Eiq '^X-Robots-Tag:.*noindex' "$scratch/headers"
    checks=$((checks+1))
done
paths=$(php -r 'require "bootstrap/autoload.php"; foreach((new Denors\Content\BlogCatalog("resources/content/blog.json"))->paths() as $path)echo $path,"\n";')
while IFS= read -r path; do
    code=$(curl -q --noproxy '*' --connect-timeout 10 --max-time 30 -sS -D "$scratch/headers" -o "$scratch/body" -w '%{http_code}' "$base$path")
    [[ "$code" == 200 ]] || fail "GET $path expected 200, got $code"
    ! grep -Eiq '^Location:' "$scratch/headers"
    grep -Eiq '^X-Robots-Tag:.*noindex' "$scratch/headers"
    grep -q '<h1' "$scratch/body"
    # Git Bash must not turn a URL path into a Windows filesystem path.
    MSYS2_ARG_CONV_EXCL='/blog/' php tests/check-blog-response.php "$scratch/body" "$base" "$path"
    checks=$((checks+1))
done <<< "$paths"
for path in /privacy-policy/ /delivery/ /product-tag/not-in-approved-list/; do
    code=$(curl -q --noproxy '*' --connect-timeout 10 --max-time 30 -sS -D "$scratch/headers" -o "$scratch/body" -w '%{http_code}' "$base$path")
    [[ "$code" == 404 ]] || fail "GET $path expected 404, got $code"
    ! grep -Eiq '^Location:' "$scratch/headers"
    checks=$((checks+1))
done
echo "PASS: $checks live blog/redirect/preserved-404 HTTP checks."
