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
    public const DEFAULT_MILESTONES = [7, 3, 0];

    protected $signature = 'payments:check-reminders
        {--milestones=7,3,0 : Días exactos antes del vencimiento separados por coma (ej. 7,3,0)}
        {--today-only : Enviar únicamente recordatorios de pagos que vencen hoy}
        {--user= : ID de usuario específico (útil para pruebas)}
        {--dry-run : Mostrar el resumen sin enviar notificaciones}';

    protected $description = 'Envía notificaciones individuales en CINSDEI App a usuarios activados 7 días antes, 3 días antes y el día del vencimiento de pago.';

    public function handle(): int
    {
        $today = Carbon::now('America/Mexico_City')->startOfDay();
        $todayOnly = (bool) $this->option('today-only');
        $milestones = $todayOnly ? [0] : self::parseMilestones((string) $this->option('milestones'));

        $items = self::collectUpcomingPayments($today, max($milestones), $milestones);

        if (empty($items)) {
            $this->info('Sin fechas límite de pago para los días configurados (' . implode(', ', $milestones) . ').');
            return self::SUCCESS;
        }

        $this->info('Pagos encontrados (' . ($todayOnly ? 'solo hoy' : 'días ' . implode('/', $milestones)) . '): ' . count($items));

        $usersQuery = User::query()
            ->where('activo', true)
            ->where('notify_payment_reminders', true)
            ->whereHas('pushSubscriptions');

        if ($this->option('user')) {
            $usersQuery->where('id', (int) $this->option('user'));
        }

        $users = $usersQuery->get();

        if ($users->isEmpty()) {
            $this->warn('No hay usuarios activos con recordatorios habilitados y dispositivo vinculado en CINSDEI App.');
            return self::SUCCESS;
        }

        if ($this->option('dry-run')) {
            foreach ($items as $item) {
                $this->line("  [{$item['due_date']} | +{$item['days_left']}d] {$item['afiliado']} - {$item['label']}");
            }
            $this->info('Dry-run: se habrían enviado ' . count($items) . ' notificación(es) individual(es) a ' . $users->count() . ' usuario(s): ' . $users->pluck('name')->implode(', '));
            return self::SUCCESS;
        }

        $sentNotifications = 0;
        foreach ($users as $user) {
            foreach ($items as $item) {
                try {
                    $user->notify(new PaymentDueReminder($item));
                    $sentNotifications++;
                } catch (\Throwable $e) {
                    Log::warning('Error enviando notificación de recordatorio de pago', [
                        'user_id' => $user->id,
                        'payment_key' => $item['key'] ?? null,
                        'error' => $e->getMessage(),
                    ]);
                    $this->error("Error con usuario #{$user->id} ({$user->name}): {$e->getMessage()}");
                }
            }
        }

        $this->info("Notificaciones enviadas en CINSDEI App: {$sentNotifications} aviso(s) a {$users->count()} usuario(s).");
        return self::SUCCESS;
    }

    /**
     * Parsea una lista de días exactos (ej. "7,3,0") en enteros válidos [0..31].
     *
     * @return array<int, int>
     */
    public static function parseMilestones(string $raw): array
    {
        $parsed = array_values(array_unique(array_filter(
            array_map(fn ($v) => is_numeric(trim($v)) ? max(0, min(31, (int) trim($v))) : null, explode(',', $raw)),
            fn ($v) => $v !== null
        )));

        return !empty($parsed) ? $parsed : self::DEFAULT_MILESTONES;
    }

    /**
     * Recolecta fechas límite de pago de TDC/Créditos y Créditos Automotrices en [today, today + days].
     * Si $onlyDays se proporciona (ej. [7, 3, 0]), filtra únicamente esos días exactos.
     *
     * @param  array<int, int>|null  $onlyDays
     * @return array<int, array<string, mixed>>
     */
    public static function collectUpcomingPayments(Carbon $today, int $days = 7, ?array $onlyDays = null): array
    {
        $maxDays = $onlyDays ? max(array_map('intval', $onlyDays)) : max(0, $days);
        $start = $today->copy()->startOfDay();
        $end = $today->copy()->addDays($maxDays)->endOfDay();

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

        // Deduplicar, filtrar por hitos exactos (si aplica) y ordenar por urgencia
        $unique = [];
        foreach ($items as $item) {
            if ($onlyDays !== null && !in_array($item['days_left'], $onlyDays, true)) {
                continue;
            }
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
