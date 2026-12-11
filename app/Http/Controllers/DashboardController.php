<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Client;
use App\Services\AiSummaryService;
use Illuminate\Http\JsonResponse;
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

        // Lista de afiliados para nota rápida, buscador y resumen IA por clave
        $clientsList = Client::select('id', 'clave', 'razon_social', 'rfc')
            ->orderByRaw("CASE WHEN clave IS NULL OR clave = '' THEN 1 ELSE 0 END ASC")
            ->orderBy('clave')
            ->orderBy('razon_social')
            ->get();

        $stats = [
            'today_appointments' => $todayAppointments->count(),
            'total_clients' => Client::count(),
        ];

        $recent_clients = Client::latest()
            ->take(6)
            ->get();

        return Inertia::render('Dashboard', [
            'stats' => $stats,
            'today_appointments' => $todayAppointments,
            'today_route_url' => $todayRouteUrl,
            'clients_list' => $clientsList,
            'recent_clients' => $recent_clients,
        ]);
    }

    /**
     * Genera resumen con IA (Groq) de bancos y documentos faltantes buscando por clave de afiliado.
     */
    public function affiliateAiSummary(Request $request, AiSummaryService $aiService): JsonResponse
    {
        $validated = $request->validate([
            'clave' => 'required|string|max:50',
        ]);

        $rawClave = trim($validated['clave']);
        $candidates = [$rawClave];
        if (preg_match('/^\d+$/', $rawClave)) {
            $candidates[] = str_pad($rawClave, 4, '0', STR_PAD_LEFT);
            $candidates[] = ltrim($rawClave, '0') ?: '0';
        }
        $candidates = array_values(array_unique($candidates));

        $client = Client::whereIn('clave', $candidates)->first();

        if (!$client) {
            return response()->json([
                'message' => "No se encontró ningún afiliado con la clave {$rawClave}.",
            ], 404);
        }

        return response()->json($aiService->analyzeAffiliateStatus($client));
    }
}
