<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Client;
use App\Models\Product;
use App\Models\Quotation;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $userId = $user->id;

        // Citas programadas para el día de hoy
        $todayAppointments = Appointment::with([
            'client:id,razon_social,calle,numero_ext,colonia,municipio,estado,cp,contactos',
            'assignedUser:id,name'
        ])
        ->whereDate('start_time', today())
        ->where(function ($q) use ($userId, $user) {
            if ($user->isAdmin()) {
                return;
            }
            $q->where('user_id', $userId)
              ->orWhere('assigned_user_id', $userId);
        })
        ->orderBy('start_time')
        ->get();

        // Generar enlace directo de Ruta Optimizada en Google Maps si hay visitas hoy
        $todayRouteUrl = null;
        if ($todayAppointments->isNotEmpty()) {
            $stops = [];
            foreach ($todayAppointments as $app) {
                if ($app->client) {
                    $addrParts = array_filter([
                        $app->client->calle,
                        $app->client->numero_ext ? '#' . $app->client->numero_ext : null,
                        $app->client->colonia,
                        $app->client->municipio,
                        $app->client->estado,
                        $app->client->cp
                    ]);
                    $addr = implode(', ', $addrParts);
                    if (!empty($addr)) {
                        $stops[] = $addr;
                    }
                }
            }
            if (count($stops) === 1) {
                $todayRouteUrl = 'https://www.google.com/maps/dir/?api=1&destination=' . urlencode($stops[0]);
            } elseif (count($stops) > 1) {
                $dest = end($stops);
                $waypoints = implode('|', array_map('urlencode', array_slice($stops, 0, -1)));
                $todayRouteUrl = 'https://www.google.com/maps/dir/?api=1&destination=' . urlencode($dest) . '&waypoints=' . $waypoints;
            }
        }

        // Cotizaciones que requieren seguimiento activo
        $pendingFollowups = $user->canManageQuotations()
            ? Quotation::with(['client:id,razon_social,contactos', 'serie:id,prefijo'])
                ->where('status', 'enviado')
                ->latest()
                ->take(8)
                ->get()
            : [];

        // Lista ligera de clientes para buscador y nota rápida
        $clientsList = Client::select('id', 'razon_social', 'rfc')
            ->orderBy('razon_social')
            ->get();

        $stats = [
            'today_appointments' => $todayAppointments->count(),
            'total_clients' => Client::count(),
            'total_products' => $user->canManageQuotations() ? Product::count() : 0,
            'total_quotations' => $user->canManageQuotations() ? Quotation::count() : 0,
            'pending_quotations' => $user->canManageQuotations() 
                ? Quotation::where('status', 'enviado')->count() 
                : 0,
            'total_quoted_amount' => $user->canManageQuotations() 
                ? Quotation::where('status', '!=', 'cancelada')->sum('total') 
                : 0,
        ];

        $recent_quotations = $user->canManageQuotations()
            ? Quotation::with(['client', 'serie'])->latest()->take(6)->get()
            : [];

        $recent_clients = Client::latest()
            ->take(6)
            ->get();

        return Inertia::render('Dashboard', [
            'stats' => $stats,
            'today_appointments' => $todayAppointments,
            'today_route_url' => $todayRouteUrl,
            'pending_followups' => $pendingFollowups,
            'clients_list' => $clientsList,
            'recent_quotations' => $recent_quotations,
            'recent_clients' => $recent_clients,
        ]);
    }
}
