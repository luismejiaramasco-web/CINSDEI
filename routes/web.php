<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ChecadorController;
use App\Http\Controllers\ClientController; 
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\ConcentradosController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\IntranetController;
use App\Http\Controllers\OnlyOfficeController;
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
    ->middleware(['auth', 'verified', 'permission:dashboard.ai_summary'])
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
        ->middleware('permission:clients.edit')
        ->name('clients.comments.store');

    Route::post('/clients/{client}/documents', [ClientController::class, 'storeDocument'])
        ->middleware('permission:clients.documents')
        ->name('clients.documents.store');

    Route::delete('/clients/{client}/documents/{document}', [ClientController::class, 'destroyDocument'])
        ->middleware('permission:clients.documents')
        ->name('clients.documents.destroy');

    Route::get('/clients/{client}/documents/zip', [ClientController::class, 'downloadDocumentsZip'])
        ->middleware('permission:clients.documents')
        ->name('clients.documents.zip');

    // === EDITOR WORD EMBEBIDO (ONLYOFFICE DOCS) ===
    Route::get('/onlyoffice/documents/{document}/config', [OnlyOfficeController::class, 'documentConfig'])
        ->middleware('permission:clients.documents')
        ->name('onlyoffice.documents.config');
    Route::get('/onlyoffice/clients/{client}/bancos/{bankIndex}/contratos/{contractIndex}/config', [OnlyOfficeController::class, 'contractConfig'])
        ->middleware('permission:clients.contracts')
        ->name('onlyoffice.contracts.config');
    Route::get('/onlyoffice/intranet/documents/{document}/config', [OnlyOfficeController::class, 'intranetDocumentConfig'])
        ->middleware('permission:intranet.view')
        ->name('onlyoffice.intranet.config');

    // === INTRANET CORPORATIVA (RED SOCIAL INTERNA) ===
    Route::get('/intranet', [IntranetController::class, 'index'])
        ->middleware('permission:intranet.view')
        ->name('intranet.index');
    Route::post('/intranet/avisos', [IntranetController::class, 'storeAnnouncement'])
        ->middleware('permission:intranet.view')
        ->name('intranet.announcements.store');
    Route::patch('/intranet/avisos/{announcement}/pin', [IntranetController::class, 'togglePinAnnouncement'])
        ->middleware('permission:intranet.manage')
        ->name('intranet.announcements.pin');
    Route::delete('/intranet/avisos/{announcement}', [IntranetController::class, 'destroyAnnouncement'])
        ->middleware('permission:intranet.view')
        ->name('intranet.announcements.destroy');
    Route::post('/intranet/avisos/{announcement}/reaccion', [IntranetController::class, 'toggleReaction'])
        ->middleware('permission:intranet.view')
        ->name('intranet.announcements.react');
    Route::post('/intranet/avisos/{announcement}/comentarios', [IntranetController::class, 'storeComment'])
        ->middleware('permission:intranet.view')
        ->name('intranet.comments.store');
    Route::delete('/intranet/comentarios/{comment}', [IntranetController::class, 'destroyComment'])
        ->middleware('permission:intranet.view')
        ->name('intranet.comments.destroy');
    Route::patch('/intranet/mi-cumpleanos', [IntranetController::class, 'updateMyBirthday'])
        ->middleware('permission:intranet.view')
        ->name('intranet.birthday.update');
    Route::post('/intranet/documentos', [IntranetController::class, 'storeDocument'])
        ->middleware('permission:intranet.manage')
        ->name('intranet.documents.store');
    Route::delete('/intranet/documentos/{document}', [IntranetController::class, 'destroyDocument'])
        ->middleware('permission:intranet.manage')
        ->name('intranet.documents.destroy');
    Route::post('/intranet/enlaces', [IntranetController::class, 'storeLink'])
        ->middleware('permission:intranet.manage')
        ->name('intranet.links.store');
    Route::delete('/intranet/enlaces/{link}', [IntranetController::class, 'destroyLink'])
        ->middleware('permission:intranet.manage')
        ->name('intranet.links.destroy');
    Route::post('/intranet/solicitudes', [IntranetController::class, 'storeRequest'])
        ->middleware('permission:intranet.view')
        ->name('intranet.requests.store');
    Route::patch('/intranet/solicitudes/{intranetRequest}/review', [IntranetController::class, 'reviewRequest'])
        ->middleware('permission:intranet.manage')
        ->name('intranet.requests.review');
    Route::delete('/intranet/solicitudes/{intranetRequest}', [IntranetController::class, 'destroyRequest'])
        ->middleware('permission:intranet.view')
        ->name('intranet.requests.destroy');

    Route::post('/clients/{client}/summary', [ClientController::class, 'generateSummary'])
        ->middleware('permission:clients.ai_summary')
        ->name('clients.summary.generate');

    // === CONTRATOS POR BANCO DEL AFILIADO (PDF / WORD PESADOS) ===
    Route::post('/clients/{client}/bancos/{bankIndex}/contratos', [ClientController::class, 'storeBankContract'])
        ->middleware('permission:clients.contracts')
        ->name('clients.bancos.contratos.store');
    Route::post('/clients/{client}/bancos/{bankIndex}/contratos/chunk', [ClientController::class, 'storeBankContractChunk'])
        ->middleware('permission:clients.contracts')
        ->name('clients.bancos.contratos.chunk');
    Route::get('/clients/{client}/bancos/{bankIndex}/contratos/{contractIndex}', [ClientController::class, 'viewBankContract'])
        ->middleware('permission:clients.contracts')
        ->name('clients.bancos.contratos.view');
    Route::delete('/clients/{client}/bancos/{bankIndex}/contratos/{contractIndex}', [ClientController::class, 'destroyBankContract'])
        ->middleware('permission:clients.contracts')
        ->name('clients.bancos.contratos.destroy');

    // === VERIFICACIÓN DE ACCESO BANCA (IMAGEN -> LISTA PARA DEPOSITAR) ===
    Route::post('/clients/{client}/bancos/{bankIndex}/verificacion', [ClientController::class, 'storeBankVerification'])
        ->middleware('permission:clients.edit')
        ->name('clients.bancos.verificacion.store');
    Route::delete('/clients/{client}/bancos/{bankIndex}/verificacion', [ClientController::class, 'destroyBankVerification'])
        ->middleware('permission:clients.edit')
        ->name('clients.bancos.verificacion.destroy');

    // === CREDENCIALES SAT POR AFILIADO (FIEL Y CSD EN ALMACENAMIENTO PRIVADO) ===
    Route::post('/clients/{client}/sat-credentials/{type}', [ClientController::class, 'storeSatCredential'])
        ->middleware('permission:clients.sat_credentials')
        ->whereIn('type', ['fiel', 'csd'])
        ->name('clients.sat-credentials.store');
    Route::get('/clients/{client}/sat-credentials/{type}/{fileKind}', [ClientController::class, 'downloadSatCredential'])
        ->middleware('permission:clients.sat_credentials')
        ->whereIn('type', ['fiel', 'csd'])
        ->whereIn('fileKind', ['cer', 'key'])
        ->name('clients.sat-credentials.download');
    Route::delete('/clients/{client}/sat-credentials/{type}', [ClientController::class, 'destroySatCredential'])
        ->middleware('permission:clients.sat_credentials')
        ->whereIn('type', ['fiel', 'csd'])
        ->name('clients.sat-credentials.destroy');

    // === CONCENTRADOS FINANCIEROS Y TERMINALES ===
    Route::get('/concentrados/saldos', [ConcentradosController::class, 'saldos'])
        ->middleware('permission:concentrados.saldos')
        ->name('concentrados.saldos');
    Route::get('/concentrados/bancos', [ConcentradosController::class, 'bancos'])
        ->middleware('permission:concentrados.bancos')
        ->name('concentrados.bancos');
    Route::get('/concentrados/cortes-pagos', [ConcentradosController::class, 'cortesPagos'])
        ->middleware('permission:concentrados.cortes_pagos')
        ->name('concentrados.cortes-pagos');
    Route::get('/concentrados/terminales', [ConcentradosController::class, 'terminales'])
        ->middleware('permission:concentrados.terminales')
        ->name('concentrados.terminales');
    Route::post('/concentrados/terminales', [ConcentradosController::class, 'storeTerminal'])
        ->middleware('permission:concentrados.terminales_manage')
        ->name('concentrados.terminales.store');
    Route::put('/concentrados/terminales/{terminal}', [ConcentradosController::class, 'updateTerminal'])
        ->middleware('permission:concentrados.terminales_manage')
        ->name('concentrados.terminales.update');
    Route::delete('/concentrados/terminales/{terminal}', [ConcentradosController::class, 'destroyTerminal'])
        ->middleware('permission:concentrados.terminales_manage')
        ->name('concentrados.terminales.destroy');
    Route::get('/concentrados/observaciones-financieras', [ConcentradosController::class, 'observacionesFinancieras'])
        ->middleware('permission:concentrados.observaciones')
        ->name('concentrados.observaciones-financieras');
    Route::post('/concentrados/observaciones-financieras/{report}/analyze', [ConcentradosController::class, 'analyzeZenfi'])
        ->middleware('permission:concentrados.observaciones_manage')
        ->name('concentrados.observaciones-financieras.analyze');
    Route::put('/concentrados/observaciones-financieras/{report}', [ConcentradosController::class, 'updateZenfi'])
        ->middleware('permission:concentrados.observaciones_manage')
        ->name('concentrados.observaciones-financieras.update');
    Route::post('/concentrados/observaciones-financieras/{report}/images', [ConcentradosController::class, 'uploadZenfiImage'])
        ->middleware('permission:concentrados.observaciones_manage')
        ->name('concentrados.observaciones-financieras.upload-image');
    Route::get('/concentrados/creditos-automotrices', [ConcentradosController::class, 'creditosAutomotrices'])
        ->middleware('permission:concentrados.creditos_automotrices')
        ->name('concentrados.creditos-automotrices');
    Route::post('/concentrados/creditos-automotrices', [ConcentradosController::class, 'storeAutomotiveCredit'])
        ->middleware('permission:concentrados.creditos_automotrices_manage')
        ->name('concentrados.creditos-automotrices.store');
    Route::put('/concentrados/creditos-automotrices/{credit}', [ConcentradosController::class, 'updateAutomotiveCredit'])
        ->middleware('permission:concentrados.creditos_automotrices_manage')
        ->name('concentrados.creditos-automotrices.update');
    Route::delete('/concentrados/creditos-automotrices/{credit}', [ConcentradosController::class, 'destroyAutomotiveCredit'])
        ->middleware('permission:concentrados.creditos_automotrices_manage')
        ->name('concentrados.creditos-automotrices.destroy');

    // === GESTIÓN DE EQUIPO ===
    Route::resource('users', UserController::class);
    Route::patch('/users/{user}/toggle-active', [UserController::class, 'toggleActive'])
        ->name('users.toggle-active');

    // === BITÁCORA GENERAL DE ACTIVIDAD ===
    Route::get('/bitacora', [ActivityLogController::class, 'index'])
        ->middleware('permission:audit.view')
        ->name('audit.index');
    Route::get('/bitacora/export', [ActivityLogController::class, 'exportCsv'])
        ->middleware('permission:audit.view')
        ->name('audit.export');

    // === RELOJ CHECADOR (ADMINISTRACIÓN DE ASISTENCIAS Y PERSONAL) ===
    Route::get('/asistencias', [ChecadorController::class, 'index'])
        ->middleware('permission:checador.view')
        ->name('asistencias.index');
    Route::get('/asistencias/export', [ChecadorController::class, 'exportCsv'])
        ->middleware('permission:checador.view')
        ->name('asistencias.export');
    Route::post('/asistencias/empleados', [ChecadorController::class, 'storeEmployee'])
        ->middleware('permission:checador.manage')
        ->name('asistencias.employees.store');
    Route::put('/asistencias/empleados/{employee}', [ChecadorController::class, 'updateEmployee'])
        ->middleware('permission:checador.manage')
        ->name('asistencias.employees.update');
    Route::delete('/asistencias/empleados/{employee}', [ChecadorController::class, 'destroyEmployee'])
        ->middleware('permission:checador.manage')
        ->name('asistencias.employees.destroy');
    Route::post('/asistencias', [ChecadorController::class, 'storeAttendance'])
        ->middleware('permission:checador.manage')
        ->name('asistencias.store');
    Route::delete('/asistencias/{attendance}', [ChecadorController::class, 'destroyAttendance'])
        ->middleware('permission:checador.manage')
        ->name('asistencias.destroy');

    // === AGENDA Y CALENDARIO ===
    Route::get('/agenda', [App\Http\Controllers\AgendaController::class, 'index'])
        ->middleware('permission:agenda.view')
        ->name('agenda.index');
    Route::get('/agenda/events', [App\Http\Controllers\AgendaController::class, 'getEvents'])
        ->middleware('permission:agenda.view')
        ->name('agenda.events');
    Route::get('/agenda/route', [App\Http\Controllers\AgendaController::class, 'getRoute'])
        ->middleware('permission:agenda.view')
        ->name('agenda.route');
    Route::post('/agenda', [App\Http\Controllers\AgendaController::class, 'store'])
        ->middleware('permission:agenda.manage')
        ->name('agenda.store');
    Route::put('/agenda/{appointment}', [App\Http\Controllers\AgendaController::class, 'update'])
        ->middleware('permission:agenda.manage')
        ->name('agenda.update');
    Route::delete('/agenda/{appointment}', [App\Http\Controllers\AgendaController::class, 'destroy'])
        ->middleware('permission:agenda.manage')
        ->name('agenda.destroy');
    Route::post('/push-subscription', [App\Http\Controllers\AgendaController::class, 'storePushSubscription'])
        ->name('push.subscribe');
    Route::post('/push-subscription/test', [App\Http\Controllers\AgendaController::class, 'sendTestPush'])
        ->name('push.test');

    // === CONFIGURACIÓN DE EMPRESA ===
    Route::get('/company', [CompanyController::class, 'edit'])
        ->middleware('permission:company.manage')
        ->name('company.edit');
    Route::post('/company', [CompanyController::class, 'update'])
        ->middleware('permission:company.manage')
        ->name('company.update');

    // === UTILIDADES API ===
    Route::get('/api/cp/{cp}', function ($cp) {
        $datos = CodigoPostal::where('cp', $cp)->get();
        return response()->json($datos);
    });
});

// Service Worker servido desde la raíz para controlar scope "/" (Chrome, Android e iOS PWA)
Route::get('/sw.js', function () {
    $path = public_path('build/sw.js');
    abort_unless(is_file($path), 404);

    return response()->file($path, [
        'Content-Type' => 'application/javascript; charset=utf-8',
        'Cache-Control' => 'no-cache, no-store, must-revalidate',
        'Service-Worker-Allowed' => '/',
    ]);
})->name('pwa.sw');

// Endpoints autenticados por JWT HS256 para comunicación directa con ONLYOFFICE Document Server
Route::get('/onlyoffice/file/{token}', [OnlyOfficeController::class, 'serveFile'])
    ->where('token', '[A-Za-z0-9\-_\.]+')
    ->name('onlyoffice.file');
Route::post('/onlyoffice/callback/{token}', [OnlyOfficeController::class, 'callback'])
    ->where('token', '[A-Za-z0-9\-_\.]+')
    ->name('onlyoffice.callback');

require __DIR__.'/auth.php';
