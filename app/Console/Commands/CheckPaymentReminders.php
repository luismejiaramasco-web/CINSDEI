<?php

namespace App\Console\Commands;

use App\Models\AutomotiveCredit;
use App\Models\Client;
use App\Models\User;
use App\Notifications\PaymentDueReminder;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class CheckPaymentReminders extends Command
{
    protected $signature = 'payments:check-reminders
        {--days=7 : Días de anticipación a consultar (0 = solo hoy)}
        {--today-only : Enviar únicamente recordatorios de pagos que vencen hoy}
        {--user= : ID de usuario específico (útil para pruebas)}
        {--dry-run : Mostrar el resumen sin enviar notificaciones}';

    protected $description = 'Envía notificaciones Push PWA a usuarios activados sobre fechas límite de pago próximas (desde 7 días antes).';

    public function handle(): int
    {
        $today = Carbon::now('America/Mexico_City')->startOfDay();
        $todayOnly = (bool) $this->option('today-only');
        $days = $todayOnly ? 0 : max(0, min(31, (int) $this->option('days')));

        $items = self::collectUpcomingPayments($today, $days);

        if (empty($items)) {
            $this->info('Sin fechas límite de pago en la ventana consultada.');
            return self::SUCCESS;
        }

        $this->info('Pagos encontrados en ventana (' . ($todayOnly ? 'solo hoy' : "0..{$days} días") . '): ' . count($items));

        $usersQuery = User::query()
            ->where('activo', true)
            ->where('notify_payment_reminders', true)
            ->whereHas('pushSubscriptions');

        if ($this->option('user')) {
            $usersQuery->where('id', (int) $this->option('user'));
        }

        $users = $usersQuery->get();

        if ($users->isEmpty()) {
            $this->warn('No hay usuarios activos con recordatorios habilitados y dispositivo PWA suscrito.');
            return self::SUCCESS;
        }

        if ($this->option('dry-run')) {
            foreach ($items as $item) {
                $this->line("  [{$item['due_date']} | +{$item['days_left']}d] {$item['afiliado']} - {$item['label']}");
            }
            $this->info('Dry-run: se habría notificado a ' . $users->count() . ' usuario(s): ' . $users->pluck('name')->implode(', '));
            return self::SUCCESS;
        }

        $sent = 0;
        foreach ($users as $user) {
            try {
                $user->notify(new PaymentDueReminder($items));
                $sent++;
            } catch (\Throwable $e) {
                Log::warning('Error enviando push de recordatorio de pagos', [
                    'user_id' => $user->id,
                    'error' => $e->getMessage(),
                ]);
                $this->error("Error con usuario #{$user->id} ({$user->name}): {$e->getMessage()}");
            }
        }

        $this->info("Notificaciones PWA enviadas a {$sent} de {$users->count()} usuario(s).");
        return self::SUCCESS;
    }

    /**
     * Recolecta fechas límite de pago de TDC/Créditos y Créditos Automotrices en [today, today + days].
     *
     * @return array<int, array<string, mixed>>
     */
    public static function collectUpcomingPayments(Carbon $today, int $days = 7): array
    {
        $start = $today->copy()->startOfDay();
        $end = $today->copy()->addDays(max(0, $days))->endOfDay();

        $items = [];

        // 1. Pagos de TDC / Créditos en Client->bancos
        $clients = Client::select('id', 'clave', 'razon_social', 'bancos')
            ->whereNotNull('bancos')
            ->get();

        // Meses cubiertos por el rango (puede cruzar cambio de mes o año)
        $months = [];
        $cursor = $start->copy()->startOfMonth();
        while ($cursor->lte($end)) {
            $months[] = [$cursor->year, $cursor->month, $cursor->daysInMonth];
            $cursor->addMonth();
        }

        foreach ($clients as $client) {
            if (!is_array($client->bancos)) {
                continue;
            }

            foreach ($client->bancos as $bancoIdx => $banco) {
                if (!is_array($banco)) {
                    continue;
                }

                $fechaPago = !empty($banco['fecha_pago']) ? (int) $banco['fecha_pago'] : null;
                if (!$fechaPago || $fechaPago < 1 || $fechaPago > 31) {
                    continue;
                }

                $bancoNombre = !empty($banco['banco']) ? (string) $banco['banco'] : 'TDC';
                $producto = !empty($banco['producto']) ? " ({$banco['producto']})" : '';
                $amount = isset($banco['adeudo_pago']) && $banco['adeudo_pago'] !== ''
                    ? (float) $banco['adeudo_pago']
                    : null;

                foreach ($months as [$year, $month, $daysInMonth]) {
                    $day = min($fechaPago, $daysInMonth);
                    $dueDate = Carbon::create($year, $month, $day, 0, 0, 0, $start->timezone);

                    if ($dueDate->between($start, $end)) {
                        $items[] = [
                            'key' => "tdc_{$client->id}_{$bancoIdx}_{$dueDate->toDateString()}",
                            'type' => 'pago',
                            'due_date' => $dueDate->toDateString(),
                            'days_left' => (int) $start->diffInDays($dueDate, false),
                            'afiliado' => $client->razon_social,
                            'label' => $bancoNombre . $producto,
                            'amount' => $amount,
                        ];
                    }
                }
            }
        }

        // 2. Pagos de Créditos Automotrices activos
        $autoCredits = AutomotiveCredit::with('client:id,razon_social,clave')
            ->where('activo', true)
            ->get();

        foreach ($autoCredits as $credit) {
            foreach ($credit->buildAgendaEvents($start, $end) as $ev) {
                $dueDate = Carbon::parse(substr((string) ($ev['start_time'] ?? ''), 0, 10), $start->timezone)->startOfDay();
                if (!$dueDate->between($start, $end)) {
                    continue;
                }
                $details = $ev['credit_details'] ?? [];
                $items[] = [
                    'key' => (string) ($ev['id'] ?? "auto_{$credit->id}_{$dueDate->toDateString()}"),
                    'type' => 'credito_automotriz',
                    'due_date' => $dueDate->toDateString(),
                    'days_left' => (int) $start->diffInDays($dueDate, false),
                    'afiliado' => (string) ($details['afiliado'] ?? $credit->afiliado_nombre),
                    'label' => 'Auto ' . ($details['acreedor'] ?? $credit->acreedor ?? 'Crédito'),
                    'amount' => isset($details['importe']) ? (float) $details['importe'] : null,
                ];
            }
        }

        // Deduplicar y ordenar por urgencia (días restantes asc, monto desc)
        $unique = [];
        foreach ($items as $item) {
            $unique[$item['key']] = $item;
        }
        $list = array_values($unique);

        usort($list, function (array $a, array $b) {
            if ($a['days_left'] !== $b['days_left']) {
                return $a['days_left'] <=> $b['days_left'];
            }
            return ($b['amount'] ?? 0) <=> ($a['amount'] ?? 0);
        });

        return $list;
    }
}
