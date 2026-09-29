#!/bin/bash

# Script para preparar el despliegue de CiberWin en Hostinger

echo "--- Preparando paquete de despliegue ---"

# 1. Asegurarse de que el build esté actualizado (opcional si ya se corrió)
# npm run build

# 2. Nombre del archivo de salida
ZIP_NAME="despliegue_agendasipnet.zip"

echo "--- Iniciando empaquetado para AgendaSipNet ---"
# 3. Eliminar si ya existe uno anterior
if [ -f "$ZIP_NAME" ]; then
    rm "$ZIP_NAME"
fi

# 4. Crear el ZIP excluyendo carpetas pesadas o innecesarias
echo "Creando archivo comprimido: $ZIP_NAME..."

zip -r "$ZIP_NAME" . -x \
    "node_modules/*" \
    ".git/*" \
    ".env" \
    "storage/logs/*" \
    "storage/framework/cache/data/*" \
    "storage/framework/sessions/*" \
    "storage/framework/views/*" \
    "bootstrap/cache/*.php" \
    "storage/app/public/*" \
    "public/storage" \
    "preparar_subida.sh" \
    ".DS_Store" \
    "*/.DS_Store"

echo "--- Finalizado ---"
echo "El archivo $ZIP_NAME ha sido creado en la raíz de tu proyecto."
echo "Ahora puedes subir este archivo a Hostinger."
