<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreQuotationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $items = $this->input('items', []);
        if (is_array($items)) {
            foreach ($items as &$item) {
                if (isset($item['product_id']) && ($item['product_id'] === '' || $item['product_id'] === '0')) {
                    $item['product_id'] = null;
                }
                if (isset($item['tax_id']) && ($item['tax_id'] === '' || $item['tax_id'] === '0')) {
                    $item['tax_id'] = null;
                }
            }
            $this->merge(['items' => $items]);
        }

        if ($this->has('vencimiento') && $this->input('vencimiento') === '') {
            $this->merge(['vencimiento' => null]);
        }
    }

    public function rules(): array
    {
        return [
            'client_id' => 'required|exists:clients,id',
            'serie_id' => 'required|exists:series,id',
            'moneda' => 'required|string|max:10',
            'tipo_cambio' => 'required|numeric|min:0.0001',
            'terminos_pago' => 'nullable|string|max:1000',
            'notas' => 'nullable|string|max:65000',
            'vencimiento' => 'nullable|date',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'nullable|exists:products,id',
            'items.*.tax_id' => 'nullable|exists:taxes,id',
            'items.*.nombre_item' => 'required|string|max:255',
            'items.*.descripcion_item' => 'nullable|string|max:65000',
            'items.*.cantidad' => 'required|numeric|min:0.01',
            'items.*.precio_unitario' => 'required|numeric|min:0',
            'items.*.discount_percentage' => 'nullable|numeric|min:0|max:100',
        ];
    }
}
