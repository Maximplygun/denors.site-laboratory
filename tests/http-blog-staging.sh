#!/usr/bin/env bash
# Read-only exact-map checks. No production requests or catch-all redirect assumptions.
set -Eeuo pipefail
cd "$(dirname "${BASH_SOURCE[0]}")/.."
base=${1:-https://denors.site-laboratory.ru}
base=${base%/}
[[ "$base" == https://denors.site-laboratory.ru || "$base" =~ ^http://127\.0\.0\.1:[0-9]+$ ]] || exit 1
scratch=$(mktemp -d)
trap 'rm -f -- "$scratch/headers" "$scratch/body" "$scratch/map"; rmdir -- "$scratch"' EXIT
php -r 'foreach(require "config/blog-redirects.php" as $source=>$target)echo $source,"\t",$target,"\n";' > "$scratch/map"
checks=0
while IFS=$'\t' read -r source target; do
    code=$(curl -q --noproxy '*' --connect-timeout 10 --max-time 30 -sS -D "$scratch/headers" -o "$scratch/body" -w '%{http_code}' "$base$source")
    [[ "$code" == 301 ]]
    location=$(tr -d '\r' < "$scratch/headers" | sed -n 's/^[Ll][Oo][Cc][Aa][Tt][Ii][Oo][Nn]:[[:space:]]*//p')
    [[ "$location" == "$target" ]]
    grep -Eiq '^X-Robots-Tag:.*noindex' "$scratch/headers"
    checks=$((checks+1))
done < "$scratch/map"
paths=$(php -r 'require "bootstrap/autoload.php"; foreach((new Denors\Content\BlogCatalog("resources/content/blog.json"))->paths() as $path)echo $path,"\n";')
while IFS= read -r path; do
    code=$(curl -q --noproxy '*' --connect-timeout 10 --max-time 30 -sS -D "$scratch/headers" -o "$scratch/body" -w '%{http_code}' "$base$path")
    [[ "$code" == 200 ]]
    ! grep -Eiq '^Location:' "$scratch/headers"
    grep -Eiq '^X-Robots-Tag:.*noindex' "$scratch/headers"
    grep -q '<h1' "$scratch/body"
    checks=$((checks+1))
done <<< "$paths"
for path in /privacy-policy/ /delivery/ /product-tag/not-in-approved-list/; do
    code=$(curl -q --noproxy '*' --connect-timeout 10 --max-time 30 -sS -D "$scratch/headers" -o "$scratch/body" -w '%{http_code}' "$base$path")
    [[ "$code" == 404 ]]
    ! grep -Eiq '^Location:' "$scratch/headers"
    checks=$((checks+1))
done
echo "PASS: $checks live blog/redirect/preserved-404 HTTP checks."
