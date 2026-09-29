<?php
$logFile = __DIR__ . '/../storage/logs/laravel.log';

if (!file_exists($logFile)) {
    die("El archivo de log no existe en: " . $logFile);
}

// Leer las últimas 100 líneas del archivo
$lines = file($logFile);
$lastLines = array_slice($lines, -100);

echo "<h2>Últimas 100 líneas de laravel.log</h2>";
echo "<pre style='background: #2d2d2d; color: #4af626; padding: 15px; font-size: 13px; white-space: pre-wrap; overflow-wrap: break-word;'>";
foreach ($lastLines as $line) {
    echo htmlspecialchars($line);
}
echo "</pre>";
