#!/bin/bash

echo "🚀 Iniciando despliegue de AgendaSipNet..."

# 1. Crear directorios remotos
echo "📁 Preparando carpetas en el servidor..."
ssh ciberwin@agenda.ciberwin.net "mkdir -p /home3/ciberwin/agenda_core /home3/ciberwin/public_html/agenda"

# 2. Subir el núcleo de la aplicación (Core)
echo "📦 Subiendo núcleo del sistema (esto puede tardar un poco)..."
rsync -avz --exclude='node_modules' --exclude='vendor' --exclude='.git' --exclude='public' --exclude='storage/*.php' ./ ciberwin@agenda.ciberwin.net:/home3/ciberwin/agenda_core/

# 3. Subir el contenido público (Web)
echo "🌐 Subiendo contenido web y assets compilados..."
rsync -avz ./public/ ciberwin@agenda.ciberwin.net:/home3/ciberwin/public_html/agenda/

# 4. Activar index de producción
echo "⚙️ Configurando index.php de producción..."
ssh ciberwin@agenda.ciberwin.net "cp /home3/ciberwin/public_html/agenda/index_production.php /home3/ciberwin/public_html/agenda/index.php"

# 5. Ejecutar comandos remotos
echo "🛠️ Ejecutando optimizaciones en el servidor..."
ssh ciberwin@agenda.ciberwin.net "cd /home3/ciberwin/agenda_core && composer install --no-dev --optimize-autoloader && php artisan migrate --force && php artisan storage:link && php artisan config:cache && php artisan route:cache"

echo "✅ ¡Despliegue completado con éxito!"
echo "Accede a: https://agenda.ciberwin.net"
