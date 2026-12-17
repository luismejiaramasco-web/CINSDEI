<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AutomotiveCredit extends Model
{
    use HasFactory;

    protected $fillable = [
        'client_id',
        'secuencia',
        'afiliado_nombre',
        'tipo_credito',
        'fecha_inicio',
        'vehiculo_marca',
        'vehiculo_linea',
        'vehiculo_modelo',
        'vehiculo_serie',
        'acreedor',
        'monto_credito',
        'monto_total_pagar',
        'plazo_meses',
        'dia_pago',
        'primer_pago_fecha',
        'fecha_pago_texto',
        'pago_inicial_fecha',
        'pago_inicial_concepto',
        'pago_inicial_importe',
        'pagos_detalle',
        'instituciones_pago',
        'activo',
    ];

    protected $casts = [
        'fecha_inicio' => 'date:Y-m-d',
        'primer_pago_fecha' => 'date:Y-m-d',
        'pago_inicial_fecha' => 'date:Y-m-d',
        'monto_credito' => 'float',
        'monto_total_pagar' => 'float',
        'pago_inicial_importe' => 'float',
        'plazo_meses' => 'integer',
        'dia_pago' => 'integer',
        'pagos_detalle' => 'array',
        'instituciones_pago' => 'array',
        'activo' => 'boolean',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function vehicleLabel(): string
    {
        return trim(implode(' ', array_filter([
            $this->vehiculo_marca,
            $this->vehiculo_linea,
            $this->vehiculo_modelo,
        ])));
    }

    /**
     * Resuelve el importe correspondiente a un mes y número de pago (1..plazo_meses).
     */
    public function resolveAmountForPayment(Carbon $monthDate, int $paymentNumber): ?float
    {
        $tiers = is_array($this->pagos_detalle) ? $this->pagos_detalle : [];
        $ym = $monthDate->format('Y-m');

        foreach ($tiers as $tier) {
            if (!is_array($tier) || !isset($tier['importe'])) {
                continue;
            }
            if (!empty($tier['desde_mes']) && !empty($tier['hasta_mes'])) {
                if ($ym >= $tier['desde_mes'] && $ym <= $tier['hasta_mes']) {
                    return (float) $tier['importe'];
                }
                continue;
            }
            if (isset($tier['desde_pago']) && isset($tier['hasta_pago'])) {
                if ($paymentNumber >= (int) $tier['desde_pago'] && $paymentNumber <= (int) $tier['hasta_pago']) {
                    return (float) $tier['importe'];
                }
            }
        }

        if (isset($tiers[0]['importe'])) {
            return (float) $tiers[0]['importe'];
        }

        return null;
    }

    /**
     * Genera los eventos de calendario (pago inicial irregular + pagos mensuales) dentro del rango solicitado.
     *
     * @return array<int, array<string, mixed>>
     */
    public function buildAgendaEvents(Carbon $rangeStart, Carbon $rangeEnd): array
    {
        $events = [];
        $displayName = $this->client?->razon_social ?: $this->afiliado_nombre;
        $vehiculo = $this->vehicleLabel() ?: 'Vehículo';
        $instituciones = is_array($this->instituciones_pago) ? $this->instituciones_pago : [];

        // 1. Pago inicial / irregular (si existe y cae dentro del rango visible)
        if ($this->pago_inicial_fecha) {
            $initDate = Carbon::parse($this->pago_inicial_fecha)->startOfDay();
            if ($initDate->between($rangeStart->copy()->startOfDay(), $rangeEnd->copy()->endOfDay())) {
                $importe = $this->pago_inicial_importe !== null ? (float) $this->pago_inicial_importe : null;
                $importeStr = $importe !== null ? '$' . number_format($importe, 2) : '';
                $concepto = $this->pago_inicial_concepto ?: 'Pago Inicial';
                $dateStr = $initDate->format('Y-m-d');

                $events[] = [
                    'id' => "auto_init_{$this->id}_{$dateStr}",
                    'title' => trim("{$displayName} - {$concepto} Automotriz {$importeStr}"),
                    'start_time' => "{$dateStr} 00:00:00",
                    'end_time' => "{$dateStr} 23:59:59",
                    'description' => "{$concepto} de crédito automotriz ({$this->acreedor}) - {$vehiculo}.",
                    'client_id' => $this->client_id,
                    'client' => $this->client_id ? ['id' => $this->client_id, 'razon_social' => $displayName] : null,
                    'type' => 'credito_automotriz',
                    'backgroundColor' => '#7C3AED',
                    'borderColor' => '#6D28D9',
                    'credit_details' => [
                        'credit_id' => $this->id,
                        'secuencia' => $this->secuencia,
                        'afiliado' => $displayName,
                        'concepto' => $concepto,
                        'importe' => $importe,
                        'acreedor' => $this->acreedor,
                        'vehiculo' => $vehiculo,
                        'serie' => $this->vehiculo_serie,
                        'fecha_pago_texto' => $this->fecha_pago_texto,
                        'instituciones_pago' => $instituciones,
                    ],
                ];
            }
        }

        // 2. Pagos mensuales recurrentes (1 .. plazo_meses)
        $diaPago = max(1, min(31, (int) $this->dia_pago));
        $plazo = max(1, (int) $this->plazo_meses);
        $firstPayment = $this->primer_pago_fecha
            ? Carbon::parse($this->primer_pago_fecha)->startOfMonth()
            : ($this->fecha_inicio ? Carbon::parse($this->fecha_inicio)->startOfMonth()->addMonth() : now()->startOfMonth());

        $lastPayment = $firstPayment->copy()->addMonths($plazo - 1)->endOfMonth();

        $cursor = $rangeStart->copy()->startOfMonth();
        if ($cursor->lt($firstPayment)) {
            $cursor = $firstPayment->copy();
        }
        $limit = $rangeEnd->copy()->endOfMonth();
        if ($limit->gt($lastPayment)) {
            $limit = $lastPayment->copy();
        }

        while ($cursor->lte($limit)) {
            $paymentNumber = (($cursor->year - $firstPayment->year) * 12) + ($cursor->month - $firstPayment->month) + 1;
            if ($paymentNumber >= 1 && $paymentNumber <= $plazo) {
                $day = min($diaPago, $cursor->daysInMonth);
                $dateStr = sprintf('%04d-%02d-%02d', $cursor->year, $cursor->month, $day);
                $importe = $this->resolveAmountForPayment($cursor, $paymentNumber);
                $importeStr = $importe !== null ? '$' . number_format($importe, 2) : '';

                $events[] = [
                    'id' => "auto_pago_{$this->id}_{$cursor->year}_{$cursor->month}",
                    'title' => trim("{$displayName} - Pago {$paymentNumber}/{$plazo} Automotriz {$importeStr}"),
                    'start_time' => "{$dateStr} 00:00:00",
                    'end_time' => "{$dateStr} 23:59:59",
                    'description' => "Pago #{$paymentNumber} de {$plazo} ({$this->acreedor}) - {$vehiculo}.",
                    'client_id' => $this->client_id,
                    'client' => $this->client_id ? ['id' => $this->client_id, 'razon_social' => $displayName] : null,
                    'type' => 'credito_automotriz',
                    'backgroundColor' => '#7C3AED',
                    'borderColor' => '#6D28D9',
                    'credit_details' => [
                        'credit_id' => $this->id,
                        'secuencia' => $this->secuencia,
                        'afiliado' => $displayName,
                        'concepto' => "Pago {$paymentNumber} de {$plazo}",
                        'importe' => $importe,
                        'acreedor' => $this->acreedor,
                        'vehiculo' => $vehiculo,
                        'serie' => $this->vehiculo_serie,
                        'fecha_pago_texto' => $this->fecha_pago_texto,
                        'instituciones_pago' => $instituciones,
                    ],
                ];
            }

            $cursor->addMonth();
        }

        return $events;
    }
}
