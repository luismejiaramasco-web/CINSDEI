#!/usr/bin/env bash
set -euo pipefail

echo "Iniciando configuracion/despliegue de CINSDEI (admin.cinsdei.com)..."

if ! php -r 'exit(version_compare(PHP_VERSION, "8.2.0", ">=") ? 0 : 1);'; then
    echo "ERROR: Laravel 12 requiere PHP >= 8.2. Version detectada: $(php -r 'echo PHP_VERSION;')"
    exit 1
fi

if [ ! -f .env ]; then
    cp .env.example .env
    echo "Se creo .env desde .env.example. Edita DB_DATABASE, DB_USERNAME y DB_PASSWORD y vuelve a ejecutar ./deploy.sh"
    exit 1
fi

composer install --no-dev --optimize-autoloader --no-interaction

if command -v npm >/dev/null 2>&1; then
    npm ci
    npm run build
else
    echo "AVISO: npm no esta instalado; asegurate de compilar los assets (npm run build)."
fi

if grep -q '^APP_KEY=$' .env; then
    php artisan key:generate --force
fi

php artisan migrate --force
php artisan storage:link || true

SEPOMEX_COUNT=$(php -r '
require "vendor/autoload.php";
$app = require "bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
echo App\Models\CodigoPostal::count();
')

if [ "$SEPOMEX_COUNT" = "0" ] && [ -f CPdescarga.txt ]; then
    echo "Importando catalogo SEPOMEX..."
    php artisan app:import-sepomex
fi

php artisan optimize:clear
php artisan optimize

echo "Listo. Verifica permisos de escritura para www-data en storage/ y bootstrap/cache/."
