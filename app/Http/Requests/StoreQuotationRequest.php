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
                // Si el concepto supera 255 caracteres, guardar los primeros 250 en nombre_item y preservar todo el exceso en descripcion_item
                if (isset($item['nombre_item']) && mb_strlen($item['nombre_item']) > 255) {
                    $fullNombre = $item['nombre_item'];
                    $item['nombre_item'] = mb_substr($fullNombre, 0, 250);
                    $exceso = mb_substr($fullNombre, 250);
                    $item['descripcion_item'] = trim($exceso . (empty($item['descripcion_item']) ? '' : "\n" . $item['descripcion_item']));
                }
            }
            $this->merge(['items' => $items]);
        }

        if ($this->has('vencimiento') && $this->input('vencimiento') === '') {
            $this->merge(['vencimiento' => null]);
        }
    }

    public function messages(): array
    {
        return [
            'client_id.required' => 'Debes seleccionar un cliente.',
            'serie_id.required' => 'Debes seleccionar una serie.',
            'items.required' => 'Debes incluir al menos una partida.',
            'items.*.nombre_item.required' => 'El concepto o título de cada partida es obligatorio.',
            'items.*.nombre_item.max' => 'El concepto de la partida no debe superar 255 caracteres.',
            'items.*.cantidad.required' => 'La cantidad de cada partida es obligatoria.',
            'items.*.precio_unitario.required' => 'El precio unitario de cada partida es obligatorio.',
        ];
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
