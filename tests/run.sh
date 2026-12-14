#!/usr/bin/env bash
# Draait de tests tegen een echte PHP-webserver.
#   tests/run.sh                      → met SQLite (geen MySQL nodig)
#   DB_DSN='mysql:...' DB_USER=.. DB_PASS=.. tests/run.sh   → met MySQL/MariaDB
set -euo pipefail
cd "$(dirname "$0")/.."
tmp=$(mktemp -d)
port=${PORT:-8765}
cat > "$tmp/config.php" <<PHP
<?php return [
  'db_dsn' => '${DB_DSN:-sqlite:$tmp/test.sqlite}',
  'db_user' => '${DB_USER:-}', 'db_pass' => '${DB_PASS:-}',
  'password' => '', 'loan_days' => 21,
  'uploads_path' => '$tmp/uploads',
];
PHP
export SPEELOTHEEK_CONFIG="$tmp/config.php"
php -S 127.0.0.1:$port -t public >"$tmp/server.log" 2>&1 &
server=$!
trap 'kill $server; rm -rf "$tmp"' EXIT
sleep 0.5
BASE="http://127.0.0.1:$port" php tests/http_test.php
