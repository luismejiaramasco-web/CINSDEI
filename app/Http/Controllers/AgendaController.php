<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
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

        $appointments = $query->get();

        return response()->json($appointments);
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
        $endpoint = $request->endpoint;
        $token = $request->keys['p256dh'];
        $key = $request->keys['auth'];
        
        $request->user()->updatePushSubscription($endpoint, $token, $key);
        
        return response()->json(['success' => true]);
    }
}
