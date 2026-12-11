<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateClientRequest extends FormRequest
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
            $filteredBancos = StoreClientRequest::normalizeBancosInput($this->bancos);
            $this->merge([
                'bancos' => count($filteredBancos) > 0 ? $filteredBancos : null,
            ]);
        }
    }

    public function rules(): array
    {
        $genericRfcs = ['XAXX010101000', 'XEXX010101000'];
        $clientId = $this->route('client')->id;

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
                Rule::unique('clients', 'rfc')->ignore($clientId)->where(function ($query) use ($genericRfcs) {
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
        ], StoreClientRequest::bancosRules());
    }
}
