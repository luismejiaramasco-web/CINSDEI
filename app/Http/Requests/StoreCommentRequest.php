<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCommentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'content' => 'nullable|string|max:1000',
            'file'    => 'nullable|file|mimes:jpeg,png,gif,pdf,doc,docx,xls,xlsx,txt|mimetypes:image/jpeg,image/png,image/gif,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,text/plain|max:10240',
        ];
    }

    // Validación "Senior": Hook para verificar lógica compleja
    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            if (!$this->content && !$this->hasFile('file')) {
                $validator->errors()->add('content', 'Escribe un mensaje o adjunta un archivo.');
            }
        });
    }
}