#!/usr/bin/env bash
# Eenmalig bij het aanmaken van de Codespace: config.php voor SQLite + database met speelgoed.
set -euo pipefail
cd "$(dirname "$0")/.."
if [ ! -f config.php ]; then
  cat > config.php <<'PHP'
<?php
// Gemaakt door .devcontainer/setup.sh voor Codespaces: SQLite, geen wachtwoord.
return ['db_dsn' => 'sqlite:' . __DIR__ . '/database/speelotheek.sqlite', 'password' => ''] + require __DIR__ . '/config.example.php';
PHP
fi
if [ ! -f database/speelotheek.sqlite ]; then
  php bin/init-db.php
  # Echt speelgoed en nieuws van de huidige site; lukt dat niet, dan voorbeelddata.
  php bin/import-wordpress.php || { php bin/init-db.php --demo; echo "Import mislukt: voorbeelddata gebruikt."; }
  # Een jaar aan verzonnen uitleningen, voor de statistieken (alleen in deze testomgeving).
  php bin/demo-uitleningen.php || true
fi
