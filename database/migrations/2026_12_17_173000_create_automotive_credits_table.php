<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('automotive_credits')) {
            Schema::create('automotive_credits', function (Blueprint $table) {
                $table->id();
                $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
                $table->string('secuencia', 20)->nullable()->index();
                $table->string('afiliado_nombre');
                $table->string('tipo_credito', 80)->default('Automotriz');
                $table->date('fecha_inicio')->nullable();
                $table->string('vehiculo_marca', 100)->nullable();
                $table->string('vehiculo_linea')->nullable();
                $table->string('vehiculo_modelo', 20)->nullable();
                $table->string('vehiculo_serie', 100)->nullable()->index();
                $table->string('acreedor');
                $table->decimal('monto_credito', 14, 2)->default(0);
                $table->decimal('monto_total_pagar', 14, 2)->default(0);
                $table->unsignedSmallInteger('plazo_meses')->default(72);
                $table->unsignedTinyInteger('dia_pago')->default(1);
                $table->date('primer_pago_fecha')->nullable();
                $table->string('fecha_pago_texto')->nullable();
                $table->date('pago_inicial_fecha')->nullable();
                $table->string('pago_inicial_concepto', 120)->nullable();
                $table->decimal('pago_inicial_importe', 12, 2)->nullable();
                $table->json('pagos_detalle')->nullable();
                $table->json('instituciones_pago')->nullable();
                $table->boolean('activo')->default(true);
                $table->timestamps();
            });
        }

        // Importar relación inicial proveniente de "Créditos Automotrices.xlsx" de forma idempotente
        $records = [
            [
                'secuencia' => '0007',
                'afiliado_nombre' => 'Elizabeth Osorio Mariano',
                'tipo_credito' => 'Automotriz',
                'fecha_inicio' => '2026-11-18',
                'vehiculo_marca' => 'Chirey',
                'vehiculo_linea' => 'TIGGO 8 PHEV Luxury Suv Híbrido',
                'vehiculo_modelo' => '2026',
                'vehiculo_serie' => 'LVVAGFCD4TD016688',
                'acreedor' => 'BBVA',
                'monto_credito' => 400449.00,
                'monto_total_pagar' => 707334.21,
                'plazo_meses' => 72,
                'dia_pago' => 1,
                'primer_pago_fecha' => '2027-01-01',
                'fecha_pago_texto' => 'Día 01 de cada mes',
                'pago_inicial_fecha' => '2026-12-15',
                'pago_inicial_concepto' => 'Pago Irregular',
                'pago_inicial_importe' => 1927.34,
                'pagos_detalle' => [
                    [
                        'etiqueta' => '01 de enero a 01 de diciembre 2027',
                        'importe' => 8395.00,
                        'desde_mes' => '2027-01',
                        'hasta_mes' => '2027-12',
                        'nota' => 'Mantener al menos $8,395.00',
                    ],
                    [
                        'etiqueta' => '01 de enero 2028 a 01 de mayo 2031',
                        'importe' => 10360.00,
                        'desde_mes' => '2028-01',
                        'hasta_mes' => '2031-05',
                        'nota' => 'Mantener al menos $10,360.00',
                    ],
                    [
                        'etiqueta' => '01 de junio 2031 a 01 diciembre 2032',
                        'importe' => 10000.00,
                        'desde_mes' => '2031-06',
                        'hasta_mes' => '2032-12',
                        'nota' => 'Mantener al menos $10,000.00',
                    ],
                ],
                'instituciones_pago' => [
                    'Domiciliado a Tarjeta de Débito Banorte CLABE 072308013736318288',
                ],
            ],
            [
                'secuencia' => '0019',
                'afiliado_nombre' => 'Martha Eugenia Trejo Martinez',
                'tipo_credito' => 'Automotriz',
                'fecha_inicio' => '2026-12-01',
                'vehiculo_marca' => 'Changan',
                'vehiculo_linea' => 'Hunter Plus Doble Cabina 4X4 2.0',
                'vehiculo_modelo' => '2025',
                'vehiculo_serie' => 'LSCBBZ2A6SG803022',
                'acreedor' => 'ALSOL CONTIGO, S.A. DE C.V., SOFOM, E.N.R.',
                'monto_credito' => 481407.33,
                'monto_total_pagar' => 1128549.65,
                'plazo_meses' => 72,
                'dia_pago' => 16,
                'primer_pago_fecha' => '2027-01-16',
                'fecha_pago_texto' => 'A más tardar el día 16 de cada mes, empezando en enero de 2027',
                'pago_inicial_fecha' => null,
                'pago_inicial_concepto' => null,
                'pago_inicial_importe' => null,
                'pagos_detalle' => [
                    [
                        'etiqueta' => 'Pago 1 al 71',
                        'importe' => 15649.00,
                        'desde_pago' => 1,
                        'hasta_pago' => 71,
                    ],
                    [
                        'etiqueta' => 'Pago 72',
                        'importe' => 17470.65,
                        'desde_pago' => 72,
                        'hasta_pago' => 72,
                    ],
                ],
                'instituciones_pago' => [
                    'BBVA, Convenio CIE: 002060574 Ref. CIE: 0410255194',
                    'Banamex, Cuenta No. 7856264 Sucursal: 7017 Ref. 0410255194',
                    'Banorte, Empresa: 005484 Ref. 0410255194',
                    'Banco Azteca, Convenio: 11746 Ref. 0410255194',
                ],
            ],
            [
                'secuencia' => '0021',
                'afiliado_nombre' => 'Sandra Yazmin González Hernández',
                'tipo_credito' => 'Automotriz',
                'fecha_inicio' => '2026-12-01',
                'vehiculo_marca' => 'Changan',
                'vehiculo_linea' => 'Hunter Work Doble Cabina 4X2',
                'vehiculo_modelo' => '2025',
                'vehiculo_serie' => 'LSCBBZ2A4SG802645',
                'acreedor' => 'ALSOL CONTIGO, S.A. DE C.V., SOFOM, E.N.R.',
                'monto_credito' => 408137.59,
                'monto_total_pagar' => 914075.47,
                'plazo_meses' => 72,
                'dia_pago' => 16,
                'primer_pago_fecha' => '2027-01-16',
                'fecha_pago_texto' => 'A más tardar el día 16 de cada mes, empezando en enero de 2027',
                'pago_inicial_fecha' => null,
                'pago_inicial_concepto' => null,
                'pago_inicial_importe' => null,
                'pagos_detalle' => [
                    [
                        'etiqueta' => 'Pago 1 al 71',
                        'importe' => 12678.00,
                        'desde_pago' => 1,
                        'hasta_pago' => 71,
                    ],
                    [
                        'etiqueta' => 'Pago 72',
                        'importe' => 13937.47,
                        'desde_pago' => 72,
                        'hasta_pago' => 72,
                    ],
                ],
                'instituciones_pago' => [
                    'BBVA, Convenio CIE: 002060574 Ref. CIE: 0410255186',
                    'Banamex, Cuenta No. 7856264 Sucursal: 7017 Ref. 0410255186',
                    'Banorte, Empresa: 005484 Ref. 0410255186',
                    'Banco Azteca, Convenio: 11746 Ref. 0410255186',
                ],
            ],
        ];

        $clients = DB::table('clients')->select('id', 'clave', 'razon_social')->get();
        $normalize = static function (?string $value): string {
            $s = mb_strtolower(trim((string) $value), 'UTF-8');
            $s = strtr($s, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n']);
            return preg_replace('/\s+/', ' ', $s) ?? $s;
        };

        $now = now();
        foreach ($records as $rec) {
            if (DB::table('automotive_credits')->where('vehiculo_serie', $rec['vehiculo_serie'])->exists()) {
                continue;
            }

            $clientId = null;
            $secInt = ltrim($rec['secuencia'], '0');
            foreach ($clients as $c) {
                $cClave = trim((string) ($c->clave ?? ''));
                if ($cClave !== '' && ($cClave === $rec['secuencia'] || ltrim($cClave, '0') === $secInt)) {
                    $clientId = $c->id;
                    break;
                }
            }
            if (!$clientId) {
                $targetName = $normalize($rec['afiliado_nombre']);
                foreach ($clients as $c) {
                    if ($normalize($c->razon_social) === $targetName) {
                        $clientId = $c->id;
                        break;
                    }
                }
            }

            DB::table('automotive_credits')->insert([
                'client_id' => $clientId,
                'secuencia' => $rec['secuencia'],
                'afiliado_nombre' => $rec['afiliado_nombre'],
                'tipo_credito' => $rec['tipo_credito'],
                'fecha_inicio' => $rec['fecha_inicio'],
                'vehiculo_marca' => $rec['vehiculo_marca'],
                'vehiculo_linea' => $rec['vehiculo_linea'],
                'vehiculo_modelo' => $rec['vehiculo_modelo'],
                'vehiculo_serie' => $rec['vehiculo_serie'],
                'acreedor' => $rec['acreedor'],
                'monto_credito' => $rec['monto_credito'],
                'monto_total_pagar' => $rec['monto_total_pagar'],
                'plazo_meses' => $rec['plazo_meses'],
                'dia_pago' => $rec['dia_pago'],
                'primer_pago_fecha' => $rec['primer_pago_fecha'],
                'fecha_pago_texto' => $rec['fecha_pago_texto'],
                'pago_inicial_fecha' => $rec['pago_inicial_fecha'],
                'pago_inicial_concepto' => $rec['pago_inicial_concepto'],
                'pago_inicial_importe' => $rec['pago_inicial_importe'],
                'pagos_detalle' => json_encode($rec['pagos_detalle'], JSON_UNESCAPED_UNICODE),
                'instituciones_pago' => json_encode($rec['instituciones_pago'], JSON_UNESCAPED_UNICODE),
                'activo' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('automotive_credits');
    }
};
