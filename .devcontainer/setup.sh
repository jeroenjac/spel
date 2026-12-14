#!/usr/bin/env bash
# Eenmalig bij het aanmaken van de Codespace: config.php voor SQLite + demodatabase.
set -euo pipefail
cd "$(dirname "$0")/.."
if [ ! -f config.php ]; then
  cat > config.php <<'PHP'
<?php
// Gemaakt door .devcontainer/setup.sh voor Codespaces: SQLite, geen wachtwoord.
return [
    'db_dsn' => 'sqlite:' . __DIR__ . '/database/speelotheek.sqlite',
    'password' => '',
    'loan_days' => 21,
];
PHP
fi
if [ ! -f database/speelotheek.sqlite ]; then
  php bin/init-db.php --demo
fi
