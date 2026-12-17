<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ChecadorController;
use App\Http\Controllers\ClientController; 
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\ConcentradosController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\UserController;
use App\Models\CodigoPostal;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

// Redirección inicial: Si alguien entra a la raíz, lo mandamos al login
Route::get('/', function () {
    return redirect()->route('login');
});

// Dashboard: Estadísticas y Resumen
Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::post('/dashboard/affiliate-summary', [DashboardController::class, 'affiliateAiSummary'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard.affiliate-summary');

// === RELOJ CHECADOR (MODO KIOSCO PARA TABLET) ===
Route::get('/checador', [ChecadorController::class, 'kiosk'])->name('checador.kiosk');
Route::post('/checador/lookup', [ChecadorController::class, 'lookupPin'])
    ->middleware('throttle:30,1')
    ->name('checador.lookup');
Route::post('/checador/registrar', [ChecadorController::class, 'checkIn'])
    ->middleware('throttle:30,1')
    ->name('checador.checkin');

Route::middleware('auth')->group(function () {
    
    // === RUTAS DE PERFIL ===
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // === RUTAS DE AFILIADOS (CRM) ===
    Route::resource('clients', ClientController::class);

    // === GESTIÓN DE SEGUIMIENTO Y EXPEDIENTE ===
    Route::post('/clients/{client}/comments', [ClientController::class, 'storeComment'])
        ->name('clients.comments.store');

    Route::post('/clients/{client}/documents', [ClientController::class, 'storeDocument'])
        ->name('clients.documents.store');

    Route::delete('/clients/{client}/documents/{document}', [ClientController::class, 'destroyDocument'])
        ->name('clients.documents.destroy');

    Route::get('/clients/{client}/documents/zip', [ClientController::class, 'downloadDocumentsZip'])
        ->name('clients.documents.zip');

    Route::post('/clients/{client}/summary', [ClientController::class, 'generateSummary'])
        ->name('clients.summary.generate');

    // === CONTRATOS POR BANCO DEL AFILIADO (PDF / WORD PESADOS) ===
    Route::post('/clients/{client}/bancos/{bankIndex}/contratos', [ClientController::class, 'storeBankContract'])
        ->name('clients.bancos.contratos.store');
    Route::get('/clients/{client}/bancos/{bankIndex}/contratos/{contractIndex}', [ClientController::class, 'viewBankContract'])
        ->name('clients.bancos.contratos.view');
    Route::delete('/clients/{client}/bancos/{bankIndex}/contratos/{contractIndex}', [ClientController::class, 'destroyBankContract'])
        ->name('clients.bancos.contratos.destroy');

    // === CREDENCIALES SAT POR AFILIADO (FIEL Y CSD EN ALMACENAMIENTO PRIVADO) ===
    Route::post('/clients/{client}/sat-credentials/{type}', [ClientController::class, 'storeSatCredential'])
        ->whereIn('type', ['fiel', 'csd'])
        ->name('clients.sat-credentials.store');
    Route::get('/clients/{client}/sat-credentials/{type}/{fileKind}', [ClientController::class, 'downloadSatCredential'])
        ->whereIn('type', ['fiel', 'csd'])
        ->whereIn('fileKind', ['cer', 'key'])
        ->name('clients.sat-credentials.download');
    Route::delete('/clients/{client}/sat-credentials/{type}', [ClientController::class, 'destroySatCredential'])
        ->whereIn('type', ['fiel', 'csd'])
        ->name('clients.sat-credentials.destroy');

    // === CONCENTRADOS FINANCIEROS Y TERMINALES ===
    Route::get('/concentrados/saldos', [ConcentradosController::class, 'saldos'])->name('concentrados.saldos');
    Route::get('/concentrados/bancos', [ConcentradosController::class, 'bancos'])->name('concentrados.bancos');
    Route::get('/concentrados/cortes-pagos', [ConcentradosController::class, 'cortesPagos'])->name('concentrados.cortes-pagos');
    Route::get('/concentrados/terminales', [ConcentradosController::class, 'terminales'])->name('concentrados.terminales');
    Route::post('/concentrados/terminales', [ConcentradosController::class, 'storeTerminal'])->name('concentrados.terminales.store');
    Route::put('/concentrados/terminales/{terminal}', [ConcentradosController::class, 'updateTerminal'])->name('concentrados.terminales.update');
    Route::delete('/concentrados/terminales/{terminal}', [ConcentradosController::class, 'destroyTerminal'])->name('concentrados.terminales.destroy');
    Route::get('/concentrados/observaciones-financieras', [ConcentradosController::class, 'observacionesFinancieras'])->name('concentrados.observaciones-financieras');
    Route::post('/concentrados/observaciones-financieras/{report}/analyze', [ConcentradosController::class, 'analyzeZenfi'])->name('concentrados.observaciones-financieras.analyze');
    Route::put('/concentrados/observaciones-financieras/{report}', [ConcentradosController::class, 'updateZenfi'])->name('concentrados.observaciones-financieras.update');
    Route::post('/concentrados/observaciones-financieras/{report}/images', [ConcentradosController::class, 'uploadZenfiImage'])->name('concentrados.observaciones-financieras.upload-image');

    // === GESTIÓN DE EQUIPO ===
    Route::resource('users', UserController::class);

    // === RELOJ CHECADOR (ADMINISTRACIÓN DE ASISTENCIAS Y PERSONAL) ===
    Route::get('/asistencias', [ChecadorController::class, 'index'])->name('asistencias.index');
    Route::get('/asistencias/export', [ChecadorController::class, 'exportCsv'])->name('asistencias.export');
    Route::post('/asistencias/empleados', [ChecadorController::class, 'storeEmployee'])->name('asistencias.employees.store');
    Route::put('/asistencias/empleados/{employee}', [ChecadorController::class, 'updateEmployee'])->name('asistencias.employees.update');
    Route::delete('/asistencias/empleados/{employee}', [ChecadorController::class, 'destroyEmployee'])->name('asistencias.employees.destroy');
    Route::delete('/asistencias/{attendance}', [ChecadorController::class, 'destroyAttendance'])->name('asistencias.destroy');

    // === AGENDA Y CALENDARIO ===
    Route::get('/agenda', [App\Http\Controllers\AgendaController::class, 'index'])->name('agenda.index');
    Route::get('/agenda/events', [App\Http\Controllers\AgendaController::class, 'getEvents'])->name('agenda.events');
    Route::get('/agenda/route', [App\Http\Controllers\AgendaController::class, 'getRoute'])->name('agenda.route');
    Route::post('/agenda', [App\Http\Controllers\AgendaController::class, 'store'])->name('agenda.store');
    Route::put('/agenda/{appointment}', [App\Http\Controllers\AgendaController::class, 'update'])->name('agenda.update');
    Route::delete('/agenda/{appointment}', [App\Http\Controllers\AgendaController::class, 'destroy'])->name('agenda.destroy');
    Route::post('/push-subscription', [App\Http\Controllers\AgendaController::class, 'storePushSubscription'])->name('push.subscribe');

    // === CONFIGURACIÓN DE EMPRESA ===
    Route::get('/company', [CompanyController::class, 'edit'])->name('company.edit');
    Route::post('/company', [CompanyController::class, 'update'])->name('company.update');

    // === UTILIDADES API ===
    Route::get('/api/cp/{cp}', function ($cp) {
        $datos = CodigoPostal::where('cp', $cp)->get();
        return response()->json($datos);
    });
});

require __DIR__.'/auth.php';
