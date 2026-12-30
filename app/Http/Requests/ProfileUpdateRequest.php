<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($this->user()->id),
            ],
            'apodo' => ['nullable', 'string', 'max:255'],
            'fecha_nacimiento' => ['nullable', 'date', 'before:today'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:10240'],
            'smtp_settings' => ['nullable', 'array'],
            'smtp_settings.host' => ['nullable', 'string', 'max:255'],
            'smtp_settings.port' => ['nullable', 'integer'],
            'smtp_settings.username' => ['nullable', 'string', 'max:255'],
            'smtp_settings.password' => ['nullable', 'string', 'max:255'],
            'smtp_settings.encryption' => ['nullable', 'string', 'in:tls,ssl,none,'],
            'mail_template' => ['nullable', 'string'],
            'mail_subject' => ['nullable', 'string', 'max:255'],
        ];
    }
}
