#!/bin/bash

# Script de post-despliegue para Hostgator
echo "🚀 Iniciando tareas de post-despliegue..."

# 1. Ejecutar las migraciones sin borrar datos
echo "📦 Ejecutando migraciones de la base de datos..."
php artisan migrate --force

# 2. Limpiar la caché de la aplicación
echo "🧹 Limpiando caché..."
php artisan optimize:clear

# 3. Generar la caché de configuración y rutas para mejorar la velocidad
echo "⚡ Optimizando configuración y rutas..."
php artisan config:cache
php artisan route:cache
php artisan view:cache

echo "✅ ¡Post-despliegue completado con éxito!"
