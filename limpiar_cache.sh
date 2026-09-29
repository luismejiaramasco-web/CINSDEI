#!/bin/bash

# Script de Optimización de Producción para Hostinger
# Ejecuta este script via SSH en tu servidor tras subir una nueva versión.

echo "--- Optimizando Sistema Agendasipnet ---"

# 1. Limpiar y Regenerar Cache de Configuración
echo "Limpiando configuración..."
php artisan config:clear
echo "Cacheando configuración..."
php artisan config:cache

# 2. Limpiar y Regenerar Cache de Rutas
echo "Limpiando rutas..."
php artisan route:clear
echo "Cacheando rutas..."
php artisan route:cache

# 3. Cachear Vistas
echo "Cacheando vistas..."
php artisan view:cache

# 4. Limpiar Caché de Aplicación
echo "Limpiando application cache..."
php artisan cache:clear

# 5. Optimización del Autoloader (Recomendado)
echo "Optimizando clases..."
php artisan optimize

echo "--- Optimización Finalizada ---"
echo "El sistema debería responder mucho más rápido ahora."
