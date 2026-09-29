<?php

/**
 * LARAVEL DEPLOYMENT RUNNER FOR SHARED HOSTING
 * -------------------------------------------
 * Este script permite ejecutar comandos de Artisan sin acceso a SSH.
 * Úsalo para correr migraciones y limpiar caché después de subir archivos.
 * 
 * SEGURIDAD: 
 * 1. Cambia el valor de $token a algo secreto.
 * 2. Accede vía: tu-sitio.com/deploy.php?token=TU_TOKEN_SECRETO
 * 3. ELIMINA ESTE ARCHIVO DESPUÉS DE USARLO.
 */

$token = "ciberwin_deploy_2026"; // <--- CAMBIA ESTO POR SEGURIDAD

if (!isset($_GET['token']) || $_GET['token'] !== $token) {
    header('HTTP/1.0 403 Forbidden');
    die("Acceso no autorizado.");
}

echo "<h1>Iniciando Despliegue de AgendaSipNet...</h1>";

function base_path($path = '') {
    return __DIR__ . '/../' . $path;
}

function storage_path($path = '') {
    return base_path('storage/' . $path);
}

echo "Ruta Base: " . base_path() . "<br>";

// 0. Asegurar directorios de storage
$dirs = [
    storage_path('framework/views'),
    storage_path('framework/sessions'),
    storage_path('framework/cache'),
    storage_path('app/public')
];

foreach ($dirs as $dir) {
    if (!is_dir($dir)) {
        echo "Directorio faltante detectado, creando: $dir... ";
        if (mkdir($dir, 0755, true)) {
            echo "[OK]<br>";
        } else {
            echo "[ERROR]<br>";
        }
    }
    // Asegurar permisos
    chmod($dir, 0755);
}

require base_path('vendor/autoload.php');
$app = require_once base_path('bootstrap/app.php');
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\Artisan;

try {
    Artisan::call('migrate', ['--force' => true]);
    echo "[OK]<br>";
    echo "<pre>" . Artisan::output() . "</pre>";

    // 2. OPTIMIZACIÓN DE PRODUCCIÓN
    echo "2. Optimizando para Producción...<br>";
    $optimizations = [
        'Cache de Configuración' => 'config:cache',
        'Cache de Rutas'         => 'route:cache',
        'Cache de Vistas'        => 'view:cache',
        'Optimización General'   => 'optimize',
    ];

    foreach ($optimizations as $label => $cmd) {
        try {
            Artisan::call($cmd);
            echo "- $label... [OK]<br>";
        } catch (Exception $e) {
            echo "- $label... [ERROR] " . $e->getMessage() . "<br>";
        }
    }

    // 3. Limpiar caché residual
    echo "3. Limpiando caché residual...<br>";
    
    $commands = [
        'config:hide' => 'config:clear',
        'route:hide'  => 'route:clear',
        'app:hide'    => 'cache:clear',
        'compile:hide'=> 'clear-compiled',
    ];

    foreach ($commands as $label => $cmd) {
        try {
            Artisan::call($cmd);
            echo "- " . ucfirst(str_replace(':hide', '', $label)) . "... [OK]<br>";
        } catch (Exception $e) {
            echo "- " . ucfirst(str_replace(':hide', '', $label)) . "... [ERROR] " . $e->getMessage() . "<br>";
        }
    }

    // Intento de limpiar vistas (puede fallar en Hostinger)
    try {
        Artisan::call('view:clear');
        echo "- Vistas... [OK]<br>";
    } catch (Exception $e) {
        echo "- Vistas... [SALTADO] No se pudo limpiar la caché de vistas (Común en Hostinger). No es crítico.<br>";
        echo "Debug: " . $e->getMessage() . "<br>";
    }

    // 4. Sistema de Almacenamiento Físico (Zero-Symlink)
    echo "4. Configurando Almacenamiento Físico Directo... ";
    try {
        $publicStorage = __DIR__ . '/storage';
        $internalStorage = realpath(base_path('storage/app/public'));

        // 1. Eliminar link si existe para dar paso a carpeta real
        if (is_link($publicStorage)) {
            echo "Eliminando enlace simbólico obsoleto... ";
            unlink($publicStorage);
        }

        // 2. Crear carpeta real si no existe
        if (!is_dir($publicStorage)) {
            echo "Creando carpeta física 'public/storage'... ";
            mkdir($publicStorage, 0755, true);
        }

        // 3. Sincronizar archivos (Migración única)
        if ($internalStorage && is_dir($internalStorage)) {
            echo "Sincronizando archivos internos... ";
            
            function syncFiles($src, $dst) {
                $dir = opendir($src);
                @mkdir($dst, 0755, true);
                while (false !== ($file = readdir($dir))) {
                    if (($file != '.') && ($file != '..')) {
                        if (is_dir($src . '/' . $file)) {
                            syncFiles($src . '/' . $file, $dst . '/' . $file);
                        } else {
                            if (!file_exists($dst . '/' . $file)) {
                                copy($src . '/' . $file, $dst . '/' . $file);
                            }
                        }
                    }
                }
                closedir($dir);
            }
            
            syncFiles($internalStorage, $publicStorage);
            echo "[OK]<br>";
        }

        // 5. DIAGNÓSTICO: Listar archivos para verificar presencia física
        echo "<h3>4. Diagnóstico de Carpeta Pública:</h3>";
        function listFolder($path, $indent = "") {
            if (!is_dir($path)) return;
            $items = scandir($path);
            foreach ($items as $item) {
                if ($item == "." || $item == "..") continue;
                echo $indent . "- " . $item . (is_dir($path . "/" . $item) ? " <b>(DIR)</b>" : "") . "<br>";
                if (is_dir($path . "/" . $item)) {
                    listFolder($path . "/" . $item, $indent . "&nbsp;&nbsp;&nbsp;&nbsp;");
                }
            }
        }
        listFolder($publicStorage);

    } catch (Exception $e) {
        echo "[ADVERTENCIA] " . $e->getMessage() . "<br>";
    }

    echo "<h2>¡Despliegue de AgendaSipNet completado!</h2>";
    echo "Tu base de datos y archivos han sido actualizados.<br><br>";
    echo "<b>IMPORTANTE:</b> Borra este archivo (public/deploy.php) ahora mismo.";

} catch (Exception $e) {
    echo "<h2 style='color:red'>ERROR DURANTE EL DESPLIEGUE:</h2>";
    echo $e->getMessage() . "<br>";
    echo "<h4>Debug Info:</h4>";
    echo "PHP Version: " . phpversion() . "<br>";
}
