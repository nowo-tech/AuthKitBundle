#!/bin/sh
# REQ-TEST-005: run the database suites of the bundle against real PostgreSQL, MySQL and MariaDB, as the CI jobs
# `real-databases` and `load` do. Runs inside the root compose PHP service; the servers come from the "db" profile.
# Usage: .scripts/test-with-db.sh [extra phpunit flags, e.g. --coverage-text]
set -eu

FLAGS="${*:---no-coverage}"
PG='postgresql://postgres:ci-placeholder@postgres:5432/auth_kit_test?serverVersion=17&charset=utf8'
MY='mysql://root:ci-placeholder@mysql:3306/auth_kit_test?serverVersion=8.4.0&charset=utf8mb4'
MA='mysql://root:ci-placeholder@mariadb:3306/auth_kit_test?serverVersion=11.4.0-MariaDB&charset=utf8mb4'

integration() {
    # shellcheck disable=SC2086
    AUTH_KIT_TEST_DB_URL="$1" php vendor/bin/phpunit $FLAGS tests/Integration/ProgrammaticLogin/SwallowedDatabaseErrorKernelTest.php tests/Integration/HostExtensions/RevocationOnTheLockKernelTest.php
    AUTH_KIT_TEST_DB_URL="$1" php vendor/bin/phpunit $FLAGS tests/Integration/PersonalData/InvitationPersonalDataPortTest.php
    AUTH_KIT_TEST_DB_URL="$1" php vendor/bin/phpunit $FLAGS tests/Integration/PersonalData/SocialAccountPersonalDataExportTest.php
    AUTH_KIT_TEST_DB_URL="$1" php vendor/bin/phpunit $FLAGS tests/Integration/LookAlike
}

database() {
    AUTH_KIT_LOAD_DATABASE_URL="$1" php vendor/bin/phpunit $FLAGS --fail-on-skipped tests/Database
    # 2.16.0 (audit ZRC-H1): the credential health writes on a persistent connection (pooled sessions).
    AUTH_KIT_LOAD_DATABASE_PERSISTENT=1 AUTH_KIT_LOAD_DATABASE_URL="$1" php vendor/bin/phpunit $FLAGS --fail-on-skipped tests/Database/CredentialOutcomeRaceTest.php
    AUTH_KIT_LOAD_DATABASE_URL="$1" php vendor/bin/phpunit $FLAGS tests/Collation
}

for url in "$PG" "$MY" "$MA"; do
    case "$url" in "$MA") ;; *) integration "$url" ;; esac
    database "$url"
done
AUTH_KIT_TEST_DB_URL="$MA" php vendor/bin/phpunit $FLAGS tests/Integration/LookAlike
