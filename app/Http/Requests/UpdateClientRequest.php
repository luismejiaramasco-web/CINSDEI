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

    public function rules(): array
    {
        $genericRfcs = ['XAXX010101000', 'XEXX010101000'];
        $clientId = $this->route('client')->id;

        return [
            'tipo_persona' => 'nullable|in:fisica,moral',
            'rfc'          => [
                'nullable',
                'string',
                'min:12',
                'max:13',
                Rule::unique('clients', 'rfc')->ignore($clientId)->where(function ($query) use ($genericRfcs) {
                    return $query->whereNotIn('rfc', $genericRfcs);
                })
            ],
            'razon_social' => 'required|string|max:255',
            'sat_regimen_fiscal' => 'nullable|string|max:5',
            'cp'           => 'nullable|string|max:5',
            'calle'        => 'nullable|string',
            'numero_ext'   => 'nullable|string|max:20',
            'numero_int'   => 'nullable|string|max:20',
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
