<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ClientController; 
use App\Http\Controllers\ProductController;
use App\Http\Controllers\SerieController;
use App\Http\Controllers\QuotationController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\SatCatalogController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\TaxController;
use App\Http\Controllers\UserController;
use App\Models\CodigoPostal;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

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

Route::middleware('auth')->group(function () {
    
    // === RUTAS DE PERFIL ===
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // === RUTAS DE CLIENTES (CRM) ===
    // CRUD completo (index, create, store, show, edit, update, destroy)
    Route::resource('clients', ClientController::class);

    // === GESTIÓN DE SEGUIMIENTO E IA ===
    Route::post('/clients/{client}/comments', [ClientController::class, 'storeComment'])
        ->name('clients.comments.store');

    Route::post('/clients/{client}/summary', [ClientController::class, 'generateSummary'])
        ->name('clients.summary.generate');

    // === MÓDULO DE VENTAS Y COTIZACIONES ===
    Route::resource('quotations', QuotationController::class);
    Route::get('/quotations/{quotation}/view', [QuotationController::class, 'viewPdf'])->name('quotations.view');
    Route::get('/quotations/{quotation}/download', [QuotationController::class, 'downloadPdf'])->name('quotations.download');
    Route::get('/quotations/{quotation}/xml', [QuotationController::class, 'downloadXml'])->name('quotations.xml');
    Route::post('/quotations/{quotation}/timbrar', [QuotationController::class, 'timbrar'])->name('quotations.timbrar');
    Route::post('/quotations/{quotation}/send', [QuotationController::class, 'sendEmail'])->name('quotations.send');
    Route::patch('/quotations/{quotation}/accept', [QuotationController::class, 'markAsAccepted'])->name('quotations.accept');

    // === CATÁLOGOS ===
    Route::resource('products', ProductController::class);
    Route::resource('series', SerieController::class);
    Route::resource('taxes', TaxController::class);
    Route::resource('users', UserController::class);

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

    // === CATÁLOGOS SAT ===
    Route::get('/api/sat/productos-servicios', [SatCatalogController::class, 'searchProdServ'])->name('api.sat.prodserv');
    Route::get('/api/sat/unidades', [SatCatalogController::class, 'searchUnidades'])->name('api.sat.unidades');
    Route::get('/api/sat/regimenes', [SatCatalogController::class, 'getRegimenes'])->name('api.sat.regimenes');

    // === UTILIDADES API ===
    Route::get('/api/cp/{cp}', function ($cp) {
        $datos = CodigoPostal::where('cp', $cp)->get();
        return response()->json($datos);
    });
});

require __DIR__.'/auth.php';