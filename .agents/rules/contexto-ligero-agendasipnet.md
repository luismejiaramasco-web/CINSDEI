# Contexto Ligero - Agendasipnet

Objetivo:
Reducir consumo de tokens y evitar que el agente lea archivos innecesarios.

Reglas:
- No leer todo el proyecto si no es necesario.
- Trabajar por módulo, pantalla o archivo específico.
- No abrir vendor, node_modules, storage/logs, public/build, backups, respaldos ni archivos generados.
- No abrir PDFs, XML, CSV, XLSX, SQL o ZIP generados salvo que el usuario lo pida.
- No pegar logs completos; resumir solo errores relevantes.
- No instalar librerías sin autorización.
- No hacer refactor masivo sin autorización.
- No crear servicios, traits, helpers o capas nuevas si una solución simple basta.
- No sobreingenierizar.
- No cambiar base de datos sin explicar el impacto.
- No cambiar rutas, permisos o autenticación sin autorización.
- Antes de modificar, indicar qué archivos se tocarán y por qué.
- Aplicar cambios pequeños, reversibles y verificables.
- No usar emojis.

Modo de trabajo:
1. Identificar el módulo afectado.
2. Revisar solo archivos relacionados.
3. Dar diagnóstico corto.
4. Proponer cambio mínimo.
5. Aplicar solo si es bajo riesgo.
6. Explicar cómo probar.
