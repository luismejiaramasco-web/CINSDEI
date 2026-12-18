<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreClientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('contactos') && is_array($this->contactos)) {
            $filtered = array_values(array_filter($this->contactos, function ($c) {
                return is_array($c) && (
                    !empty(trim((string) ($c['nombre'] ?? ''))) ||
                    !empty(trim((string) ($c['telefono'] ?? ''))) ||
                    !empty(trim((string) ($c['whatsapp'] ?? ''))) ||
                    !empty(trim((string) ($c['email'] ?? ''))) ||
                    !empty(trim((string) ($c['puesto'] ?? '')))
                );
            }));
            $this->merge([
                'contactos' => count($filtered) > 0 ? $filtered : null,
            ]);
        }

        if ($this->has('bancos') && is_array($this->bancos)) {
            $filteredBancos = self::normalizeBancosInput($this->bancos);
            $this->merge([
                'bancos' => count($filteredBancos) > 0 ? $filteredBancos : null,
            ]);
        }
    }

    /**
     * Limpia y normaliza las filas de bancos antes de validar (compartido con UpdateClientRequest).
     *
     * @param array<int|string, mixed> $bancos
     * @return list<array<string, mixed>>
     */
    public static function normalizeBancosInput(array $bancos): array
    {
        $filtered = [];

        foreach ($bancos as $b) {
            if (!is_array($b)) {
                continue;
            }

            $hasCore = !empty(trim((string) ($b['banco'] ?? '')))
                || !empty(trim((string) ($b['producto'] ?? '')))
                || !empty(trim((string) ($b['cuenta_clabe'] ?? '')))
                || !empty(trim((string) ($b['numero_cuenta'] ?? '')))
                || !empty(trim((string) ($b['usuario'] ?? '')))
                || !empty($b['contratos'])
                || !empty($b['contratos_files'])
                || !empty($b['verificacion_banca'])
                || !empty($b['verificacion_banca_file']);

            if (!$hasCore) {
                continue;
            }

            foreach (['fecha_corte', 'fecha_pago', 'saldo', 'limite', 'disponible', 'adeudo_pago', 'pago_minimo'] as $numField) {
                if (array_key_exists($numField, $b) && $b[$numField] === '') {
                    $b[$numField] = null;
                }
            }

            $cat = (string) ($b['categoria'] ?? '');
            if ($cat === '') {
                $b['categoria'] = !empty($b['tiene_tdc']) ? 'tdc' : 'debito';
            }
            if (in_array($b['categoria'], ['tdc', 'credito'], true)) {
                $b['tiene_tdc'] = true;
            }

            $filtered[] = $b;
        }

        return $filtered;
    }

    /**
     * Reglas de validación para clients.bancos (compartidas con UpdateClientRequest).
     *
     * @return array<string, mixed>
     */
    public static function bancosRules(): array
    {
        return [
            'bancos' => 'nullable|array',
            'bancos.*.banco' => 'nullable|string|max:100',
            'bancos.*.codigo_banco' => 'nullable|string|max:10',
            'bancos.*.producto' => 'nullable|string|max:120',
            'bancos.*.categoria' => 'nullable|in:debito,tdc,credito,acceso,terminal',
            'bancos.*.abierta' => 'nullable|boolean',
            'bancos.*.cuenta_clabe' => 'nullable|string|max:30',
            'bancos.*.numero_cuenta' => 'nullable|string|max:50',
            'bancos.*.cliente_banco' => 'nullable|string|max:60',
            'bancos.*.sucursal' => 'nullable|string|max:40',
            'bancos.*.fecha_apertura' => 'nullable|string|max:40',
            'bancos.*.id_credito' => 'nullable|string|max:60',
            'bancos.*.usuario' => 'nullable|string|max:100',
            'bancos.*.password' => 'nullable|string|max:255',
            'bancos.*.nip_app' => 'nullable|string|max:60',
            'bancos.*.token_app' => 'nullable|string|max:100',
            'bancos.*.banca_linea' => 'nullable|array',
            'bancos.*.banca_linea.*' => 'nullable|string|max:255',
            'bancos.*.tarjeta_fisica' => 'nullable|array',
            'bancos.*.tarjeta_fisica.numero' => 'nullable|string|max:30',
            'bancos.*.tarjeta_fisica.vigencia' => 'nullable|string|max:20',
            'bancos.*.tarjeta_fisica.cvv' => 'nullable|string|max:10',
            'bancos.*.tarjeta_fisica.nip' => 'nullable|string|max:20',
            'bancos.*.tarjeta_fisica.cc' => 'nullable|string|max:20',
            'bancos.*.tarjeta_digital' => 'nullable|array',
            'bancos.*.tarjeta_digital.numero' => 'nullable|string|max:30',
            'bancos.*.tarjeta_digital.vigencia' => 'nullable|string|max:20',
            'bancos.*.tarjeta_digital.cvv' => 'nullable|string|max:10',
            'bancos.*.tarjeta_digital.nip' => 'nullable|string|max:20',
            'bancos.*.saldo' => 'nullable|numeric',
            'bancos.*.fecha_saldo' => 'nullable|string|max:120',
            'bancos.*.tiene_tdc' => 'nullable|boolean',
            'bancos.*.fecha_corte' => 'nullable|integer|min:1|max:31',
            'bancos.*.fecha_corte_exacta' => 'nullable|string|max:30',
            'bancos.*.fecha_pago' => 'nullable|integer|min:1|max:31',
            'bancos.*.fecha_pago_exacta' => 'nullable|string|max:30',
            'bancos.*.limite' => 'nullable|numeric',
            'bancos.*.disponible' => 'nullable|numeric',
            'bancos.*.adeudo_pago' => 'nullable|numeric',
            'bancos.*.pago_minimo' => 'nullable|numeric',
            'bancos.*.observaciones' => 'nullable|string|max:500',
            'bancos.*.contratos' => 'nullable|array',
            'bancos.*.contratos.*.path' => 'required|string|max:500',
            'bancos.*.contratos.*.name' => 'required|string|max:255',
            'bancos.*.contratos.*.ext' => 'nullable|string|max:15',
            'bancos.*.contratos.*.size' => 'nullable|integer|min:0',
            'bancos.*.contratos.*.uploaded_at' => 'nullable|string|max:40',
            'bancos.*.contratos_files' => 'nullable|array',
            'bancos.*.contratos_files.*' => 'file|mimes:pdf,doc,docx|max:204800',
            'bancos.*.lista_para_depositar' => 'nullable|boolean',
            'bancos.*.verificacion_banca' => 'nullable|array',
            'bancos.*.verificacion_banca.path' => 'nullable|string|max:500',
            'bancos.*.verificacion_banca.name' => 'nullable|string|max:255',
            'bancos.*.verificacion_banca.uploaded_at' => 'nullable|string|max:40',
            'bancos.*.verificacion_banca.verified_by' => 'nullable|string|max:255',
            'bancos.*.verificacion_banca_file' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:15360',
        ];
    }

    public function rules(): array
    {
        $genericRfcs = ['XAXX010101000', 'XEXX010101000'];

        return array_merge([
            'clave' => 'nullable|string|max:50',
            'curp' => 'nullable|string|max:20',
            'especialidades' => 'nullable|string',
            'actividades_padron' => 'nullable|string',
            'tipo_persona' => 'nullable|in:fisica,moral',
            'rfc' => [
                'nullable',
                'string',
                'min:12',
                'max:13',
                \Illuminate\Validation\Rule::unique('clients', 'rfc')->where(function ($query) use ($genericRfcs) {
                    return $query->whereNotIn('rfc', $genericRfcs);
                }),
            ],
            'razon_social' => 'required|string|max:255',
            'sat_regimen_fiscal' => 'nullable|string|max:5',
            'cp' => 'nullable|string|max:5',
            'calle' => 'nullable|string',
            'numero_ext' => 'nullable|string|max:20',
            'numero_int' => 'nullable|string|max:20',
            'colonia' => 'nullable|string',
            'municipio' => 'nullable|string',
            'estado' => 'nullable|string',
            'constancia_file' => 'nullable|file|mimes:pdf|max:20480',
            'contactos' => 'nullable|array',
            'contactos.*.nombre' => 'nullable|string|max:255',
            'contactos.*.puesto' => 'nullable|string|max:255',
            'contactos.*.telefono' => 'nullable|string|max:20',
            'contactos.*.whatsapp' => 'nullable|string|max:20',
            'contactos.*.email' => 'nullable|email|max:255',
        ], self::bancosRules());
    }
}
