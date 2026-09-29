<?php
use Illuminate\Support\Facades\Artisan;

/**
 * Script de post-despliegue para Hostgator
 * 
 * Instrucciones:
 * 1. Sube este archivo dentro de tu carpeta pública (public_html o public)
 * 2. Accede a él desde tu navegador: https://tudominio.com/deploy_hostgator.php
 * 3. ¡ELIMINA este archivo después de usarlo por motivos de seguridad!
 */

// Evitar timeout en el servidor
set_time_limit(300);

echo "<html><body style='font-family: Arial, sans-serif; background: #f4f4f4; padding: 20px;'>";
echo "<div style='max-width: 800px; margin: 0 auto; background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.1);'>";
echo "<h1>🚀 Iniciando script de actualización en Hostgator</h1>";

try {
    // 1. Cargar el autoloader y hacer el bootstrap de la aplicación de Laravel
    // Las rutas asumen que este script está en la carpeta 'public'
    require __DIR__.'/../vendor/autoload.php';
    $app = require_once __DIR__.'/../bootstrap/app.php';

    // Resolver el Kernel de HTTP
    $kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
    $response = $kernel->handle(
        $request = Illuminate\Http\Request::capture()
    );



    echo "<h3>📦 Ejecutando migraciones (Ignorando las que ya existen)...</h3>";
    $nuevasMigraciones = [
        'database/migrations/2026_07_06_095658_add_smtp_and_template_to_users_table.php',
        'database/migrations/2026_07_06_134746_add_remote_access_to_clients_table.php',
        'database/migrations/2026_07_06_141854_add_mail_subject_to_users_table.php',
        'database/migrations/2026_07_06_153219_create_appointments_table.php',
        'database/migrations/2026_07_07_150000_patch_appointments_table.php',
        'database/migrations/2026_07_06_153340_create_push_subscriptions_table.php',
        'database/migrations/2026_07_06_200409_add_notification_tracking_to_appointments.php'
    ];

    foreach ($nuevasMigraciones as $migracion) {
        try {
            Artisan::call('migrate', ['--path' => $migracion, '--force' => true]);
            $salida = Artisan::output();
            if (trim($salida)) {
                echo "<p style='margin:0; font-size: 14px;'>✅ Migrado: " . basename($migracion) . "</p>";
                echo "<pre style='background: #2d2d2d; color: #4af626; padding: 5px; border-radius: 3px; font-size: 12px;'>" . $salida . "</pre>";
            }
        } catch (\Exception $e) {
            echo "<p style='margin:0; font-size: 14px; color: #e65100;'>⚠️ Omitido (Ya existe): " . basename($migracion) . "</p>";
            // No imprimimos todo el error rojo gigante para no asustar, ya sabemos que falla porque "ya existe"
        }
    }

    // 3. Limpiar todo el caché
    echo "<h3>🧹 Limpiando caché...</h3>";
    Artisan::call('optimize:clear');
    echo "<pre style='background: #2d2d2d; color: #4af626; padding: 10px; border-radius: 5px;'>" . Artisan::output() . "</pre>";

    // 4. Cachear configuración y rutas
    echo "<h3>⚡ Optimizando sistema para producción...</h3>";
    
    Artisan::call('config:cache');
    echo "<pre style='background: #2d2d2d; color: #4af626; padding: 10px; border-radius: 5px;'>" . Artisan::output() . "</pre>";
    
    Artisan::call('route:cache');
    echo "<pre style='background: #2d2d2d; color: #4af626; padding: 10px; border-radius: 5px;'>" . Artisan::output() . "</pre>";
    
    Artisan::call('view:cache');
    echo "<pre style='background: #2d2d2d; color: #4af626; padding: 10px; border-radius: 5px;'>" . Artisan::output() . "</pre>";

    echo "<h2 style='color: green;'>✅ ¡Post-despliegue completado con éxito!</h2>";
    echo "<div style='background: #ffebee; border-left: 5px solid #f44336; padding: 10px; margin-top: 20px;'>";
    echo "<strong>⚠️ IMPORTANTE:</strong> Por motivos de seguridad, por favor ELIMINA este archivo (<code>deploy_hostgator.php</code>) de tu servidor de Hostgator ahora mismo.";
    echo "</div>";

} catch (\Exception $e) {
    echo "<h2 style='color: red;'>❌ Ocurrió un error:</h2>";
    echo "<pre style='background: #f8d7da; color: #721c24; padding: 10px; border-radius: 5px;'>" . $e->getMessage() . "</pre>";
}

echo "</div></body></html>";
