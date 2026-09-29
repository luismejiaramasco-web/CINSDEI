<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreClientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Asumimos que el middleware auth ya protegió la ruta
    }

    public function rules(): array
    {
        $genericRfcs = ['XAXX010101000', 'XEXX010101000'];

        return [
            'tipo_persona' => 'nullable|in:fisica,moral',
            'rfc'          => [
                'nullable',
                'string',
                'min:12',
                'max:13',
                \Illuminate\Validation\Rule::unique('clients', 'rfc')->where(function ($query) use ($genericRfcs) {
                    return $query->whereNotIn('rfc', $genericRfcs);
                })
            ],
            'razon_social' => 'required|string|max:255',
            'sat_regimen_fiscal' => 'nullable|string|max:5',
            'cp'           => 'nullable|string|max:5',
            'calle'        => 'nullable|string',
            'colonia'      => 'nullable|string',
            'municipio'    => 'nullable|string',
            'estado'       => 'nullable|string',
            'constancia_file' => 'nullable|file|mimes:pdf|max:2048',
            'contactos'    => 'nullable|array',
            'contactos.*.nombre' => 'required_with:contactos|string|max:255',
            'contactos.*.puesto' => 'nullable|string|max:255',
            'contactos.*.telefono' => 'nullable|string|max:20',
            'contactos.*.whatsapp' => 'nullable|string|max:20',
            'contactos.*.email' => 'nullable|email|max:255',
            'remote_access_system' => 'nullable|string|max:100',
            'remote_access_id' => 'nullable|string|max:255',
            'remote_access_password' => 'nullable|string|max:255',
        ];
    }
}