#!/bin/sh
# `composer validate --strict`, except the one warning of the temporary onelogin/php-saml fork pin in require-dev: a
# commit reference, on purpose until onelogin ships xmlseclibs-5 support (see docs/CONTRIBUTING.md). Remove this script
# with the fork and go back to `composer validate --strict`.
set -eu
TMP=$(mktemp -d)
trap 'rm -rf "$TMP"' EXIT
sed -E 's/("onelogin\/php-saml": "dev-xmlseclibs-5)#[0-9a-f]{40}( as [0-9.]+")/\1\2/' composer.json > "$TMP/composer.json"
composer validate --strict --no-check-lock "$@" "$TMP/composer.json"
