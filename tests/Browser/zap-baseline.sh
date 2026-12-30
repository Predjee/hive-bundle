#!/bin/sh
# OWASP ZAP baseline (passive) scan of the bundle's website routes. Fails on a medium or high alert.
# Usage: zap-baseline.sh <base-url> <form-id> <submission-uuid>; needs Docker and jq.
set -eu

base_url=$1
form_id=$2
submission=$3
reports=$(pwd)/zap-report

# The host sets the CSP and framing policy for its pages: Content Security Policy header not set,
# missing anti-clickjacking header. Absence of Anti-CSRF Tokens: these pages are cached for every visitor and hold no token; the
# browser says where a request comes from, which tests/Unit/Shared/WebsitePostsAreGuardedTest.php asks of every route.
# Server side technology version with known vulnerabilities: that is the PHP of the machine that runs this scan. ZAP learns of a
# new PHP leak on any day; which PHP a site runs is up to its host. Packages with known leaks are what composer audit is for.
accepted='["10038","10020","10202","20020"]'

mkdir -p "$reports"
chmod 777 "$reports"

# Wizard page, Turbo frame, payment return page, receipt preview (POST only), and what a visitor of the shop reaches without
# ordering. Pages behind a signed link are 404 here; their headers are locked by
# tests/Unit/Invoicing/UserInterface/Http/InvoiceResponseTest.php and the functional tests of those routes.
for path in "/hive-browser-smoke/$form_id" "/_hive/form/$form_id" "/_hive/en/pay/$submission" "/_hive/receipt-preview/$form_id" \
    /_hive/en/cart /_hive/en/checkout /_hive/en/account /_hive/en/return /_hive/en/withdraw /_hive/en/wish-list "/_hive/en/catalog/search?q=a"; do
    report=$(printf '%s' "$path" | tr -c 'A-Za-z0-9' '-').json
    docker run --rm --network host -v "$reports:/zap/wrk:rw" ghcr.io/zaproxy/zaproxy:stable \
        zap-baseline.py -t "$base_url$path" -J "$report" -m 1 -I
done

findings=$(jq -r --argjson ignored "$accepted" '
    .site[].alerts[]
    | select((.riskcode | tonumber) >= 2 and (.pluginid as $id | $ignored | index($id) | not))
    | "\(.riskdesc) · \(.name) (\(.pluginid)) at \(.instances[0].uri)"
' "$reports"/*.json | sort -u)

if [ -n "$findings" ]; then
    echo "$findings"
    exit 1
fi
