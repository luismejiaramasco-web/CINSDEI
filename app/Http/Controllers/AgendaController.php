<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\AutomotiveCredit;
use App\Models\Client;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;

class AgendaController extends Controller
{
    public function index()
    {
        $clients = Client::select('id', 'razon_social as name')->orderBy('razon_social')->get();
        $users = User::select('id', 'name')->orderBy('name')->get();

        return Inertia::render('Agenda/Index', [
            'clients' => $clients,
            'users' => $users,
        ]);
    }

    public function getEvents(Request $request)
    {
        $start = $request->query('start');
        $end = $request->query('end');

        $query = Appointment::with(['client:id,razon_social', 'assignedUser:id,name']);

        // Only show appointments where the user is the creator or the assigned user
        $userId = auth()->id();
        $query->where(function ($q) use ($userId) {
            $q->where('user_id', $userId)
              ->orWhere('assigned_user_id', $userId);
        });

        if ($start && $end) {
            $query->whereBetween('start_time', [$start, $end]);
        }

        $appointments = $query->get()->map(function ($item) {
            return [
                'id' => $item->id,
                'title' => $item->title,
                'start_time' => $item->start_time,
                'end_time' => $item->end_time,
                'description' => $item->description,
                'client_id' => $item->client_id,
                'assigned_user_id' => $item->assigned_user_id,
                'client' => $item->client,
                'assigned_user' => $item->assignedUser,
                'type' => 'appointment',
            ];
        });

        // Eventos recurrentes de corte y pago de tarjetas de crédito de los afiliados
        $startDate = $start ? \Carbon\Carbon::parse($start)->startOfMonth() : now()->startOfMonth();
        $endDate = $end ? \Carbon\Carbon::parse($end)->endOfMonth() : now()->addMonths(2)->endOfMonth();

        $clients = Client::select('id', 'clave', 'rfc', 'razon_social', 'bancos')->whereNotNull('bancos')->get();
        $bankEvents = [];

        foreach ($clients as $client) {
            if (empty($client->bancos) || !is_array($client->bancos)) {
                continue;
            }

            foreach ($client->bancos as $bancoIdx => $banco) {
                $fechaCorte = !empty($banco['fecha_corte']) ? (int) $banco['fecha_corte'] : null;
                $fechaPago = !empty($banco['fecha_pago']) ? (int) $banco['fecha_pago'] : null;
                $isCreditProduct = !empty($banco['tiene_tdc']) || in_array($banco['categoria'] ?? '', ['tdc', 'credito'], true);

                if (!$isCreditProduct && !$fechaCorte && !$fechaPago) {
                    continue;
                }

                $bancoNombre = !empty($banco['banco']) ? $banco['banco'] : 'TDC';
                $rawCard = (string) ($banco['tarjeta_fisica']['numero'] ?? $banco['tarjeta_digital']['numero'] ?? '');
                $digitsCard = preg_replace('/\D/', '', $rawCard);
                $last4 = strlen($digitsCard) >= 4 ? substr($digitsCard, -4) : null;

                $bankDetails = [
                    'clave' => $client->clave,
                    'afiliado' => $client->razon_social,
                    'rfc' => $client->rfc,
                    'banco' => $bancoNombre,
                    'producto' => $banco['producto'] ?? null,
                    'categoria' => $banco['categoria'] ?? ($isCreditProduct ? 'tdc' : 'credito'),
                    'cuenta_clabe' => $banco['cuenta_clabe'] ?? null,
                    'numero_cuenta' => $banco['numero_cuenta'] ?? null,
                    'tarjeta_last4' => $last4,
                    'limite' => $banco['limite'] ?? null,
                    'disponible' => $banco['disponible'] ?? null,
                    'adeudo_pago' => $banco['adeudo_pago'] ?? null,
                    'pago_minimo' => $banco['pago_minimo'] ?? null,
                    'saldo' => $banco['saldo'] ?? null,
                    'fecha_corte' => $fechaCorte,
                    'fecha_pago' => $fechaPago,
                    'fecha_corte_exacta' => $banco['fecha_corte_exacta'] ?? null,
                    'fecha_pago_exacta' => $banco['fecha_pago_exacta'] ?? null,
                    'observaciones' => $banco['observaciones'] ?? null,
                ];

                $currentMonth = $startDate->copy();
                while ($currentMonth->lte($endDate)) {
                    $year = $currentMonth->year;
                    $month = $currentMonth->month;
                    $daysInMonth = $currentMonth->daysInMonth;

                    // Fecha de Corte
                    if ($fechaCorte && $fechaCorte >= 1 && $fechaCorte <= 31) {
                        $day = min($fechaCorte, $daysInMonth);
                        $dateStr = sprintf('%04d-%02d-%02d', $year, $month, $day);
                        $bankEvents[] = [
                            'id' => "tdc_corte_{$client->id}_{$bancoIdx}_{$year}_{$month}",
                            'title' => "{$client->razon_social} - Fecha de Corte ({$bancoNombre})",
                            'start_time' => "{$dateStr} 00:00:00",
                            'end_time' => "{$dateStr} 23:59:59",
                            'description' => "Día de corte de tarjeta/crédito ({$bancoNombre}) para {$client->razon_social}.",
                            'client_id' => $client->id,
                            'client' => ['id' => $client->id, 'razon_social' => $client->razon_social],
                            'type' => 'corte',
                            'bank_details' => $bankDetails,
                            'backgroundColor' => '#F59E0B', // Ambar / Naranja
                            'borderColor' => '#D97706',
                        ];
                    }

                    // Fecha de Pago
                    if ($fechaPago && $fechaPago >= 1 && $fechaPago <= 31) {
                        $day = min($fechaPago, $daysInMonth);
                        $dateStr = sprintf('%04d-%02d-%02d', $year, $month, $day);
                        $bankEvents[] = [
                            'id' => "tdc_pago_{$client->id}_{$bancoIdx}_{$year}_{$month}",
                            'title' => "{$client->razon_social} - Fecha de Pago ({$bancoNombre})",
                            'start_time' => "{$dateStr} 00:00:00",
                            'end_time' => "{$dateStr} 23:59:59",
                            'description' => "Día límite de pago de tarjeta/crédito ({$bancoNombre}) para {$client->razon_social}.",
                            'client_id' => $client->id,
                            'client' => ['id' => $client->id, 'razon_social' => $client->razon_social],
                            'type' => 'pago',
                            'bank_details' => $bankDetails,
                            'backgroundColor' => '#EF4444', // Rojo / Alerta
                            'borderColor' => '#DC2626',
                        ];
                    }

                    $currentMonth->addMonth();
                }
            }
        }

        // Eventos de pagos de Créditos Automotrices activos
        $autoCredits = AutomotiveCredit::with('client:id,razon_social,clave')
            ->where('activo', true)
            ->get();
        $autoEvents = [];
        foreach ($autoCredits as $credit) {
            foreach ($credit->buildAgendaEvents($startDate, $endDate) as $ev) {
                $autoEvents[] = $ev;
            }
        }

        $allEvents = array_merge($appointments->toArray(), $bankEvents, $autoEvents);

        return response()->json($allEvents);
    }

    public function getRoute(Request $request)
    {
        $date = $request->query('date', now()->toDateString());
        $userId = auth()->id();

        // Get appointments for the specific date where the user is involved
        $appointments = Appointment::with('client')
            ->whereDate('start_time', $date)
            ->where(function($q) use ($userId) {
                $q->where('user_id', $userId)
                  ->orWhere('assigned_user_id', $userId);
            })
            ->orderBy('start_time')
            ->get();

        $stops = [];

        foreach ($appointments as $appointment) {
            if ($appointment->client) {
                $client = $appointment->client;
                
                // Construct address
                $addressParts = array_filter([
                    $client->calle,
                    $client->numero_ext,
                    $client->colonia,
                    $client->municipio,
                    $client->estado,
                    $client->cp
                ]);
                
                $address = implode(', ', $addressParts);

                if (!empty($address)) {
                    $stops[] = [
                        'id' => $appointment->id,
                        'title' => $appointment->title,
                        'time' => date('H:i', strtotime($appointment->start_time)),
                        'client_name' => $client->razon_social,
                        'address' => $address,
                        'lat' => null, // Optional if we had coordinates
                        'lng' => null
                    ];
                }
            }
        }

        return response()->json($stops);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'start_time' => 'required|date',
            'end_time' => 'required|date|after_or_equal:start_time',
            'client_id' => 'nullable|exists:clients,id',
            'assigned_user_id' => 'nullable|exists:users,id',
        ]);

        $validated['user_id'] = auth()->id();
        $validated['client_id'] = !empty($validated['client_id']) ? $validated['client_id'] : null;
        $validated['assigned_user_id'] = !empty($validated['assigned_user_id']) ? $validated['assigned_user_id'] : null;

        $appointment = Appointment::create($validated);

        return redirect()->back()->with('success', 'Cita creada exitosamente.');
    }

    public function update(Request $request, Appointment $appointment)
    {
        // Check authorization
        if ($appointment->user_id !== auth()->id() && $appointment->assigned_user_id !== auth()->id()) {
            abort(403, 'No autorizado.');
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'start_time' => 'required|date',
            'end_time' => 'required|date|after_or_equal:start_time',
            'client_id' => 'nullable|exists:clients,id',
            'assigned_user_id' => 'nullable|exists:users,id',
            'status' => 'nullable|string',
        ]);

        if (array_key_exists('client_id', $validated)) {
            $validated['client_id'] = !empty($validated['client_id']) ? $validated['client_id'] : null;
        }
        if (array_key_exists('assigned_user_id', $validated)) {
            $validated['assigned_user_id'] = !empty($validated['assigned_user_id']) ? $validated['assigned_user_id'] : null;
        }

        $appointment->update($validated);

        return redirect()->back()->with('success', 'Cita actualizada exitosamente.');
    }

    public function destroy(Appointment $appointment)
    {
        if ($appointment->user_id !== auth()->id()) {
            abort(403, 'No autorizado.');
        }

        $appointment->delete();

        return redirect()->back()->with('success', 'Cita eliminada exitosamente.');
    }

    public function storePushSubscription(Request $request)
    {
        $validated = $request->validate([
            'endpoint' => 'required|string|max:2048',
            'keys.p256dh' => 'required|string',
            'keys.auth' => 'required|string',
        ]);

        $request->user()->updatePushSubscription(
            $validated['endpoint'],
            $validated['keys']['p256dh'],
            $validated['keys']['auth']
        );

        return response()->json(['success' => true]);
    }

    public function sendTestPush(Request $request)
    {
        $user = $request->user();
        if (!$user || $user->pushSubscriptions()->count() === 0) {
            return response()->json([
                'success' => false,
                'message' => 'Primero activa las notificaciones en este dispositivo.',
            ], 422);
        }

        $today = \Carbon\Carbon::now('America/Mexico_City')->startOfDay();
        $items = \App\Console\Commands\CheckPaymentReminders::collectUpcomingPayments(
            $today,
            7,
            \App\Console\Commands\CheckPaymentReminders::DEFAULT_MILESTONES
        );
        if (empty($items)) {
            $items = \App\Console\Commands\CheckPaymentReminders::collectUpcomingPayments($today, 7);
        }

        $sampleItem = $items[0] ?? null;

        try {
            $user->notify(new \App\Notifications\PaymentDueReminder($sampleItem, isTest: true));
            return response()->json([
                'success' => true,
                'message' => 'Notificación de prueba enviada a CINSDEI App.',
                'upcoming_count' => count($items),
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'No se pudo enviar la notificación: ' . $e->getMessage(),
            ], 500);
        }
    }
}
