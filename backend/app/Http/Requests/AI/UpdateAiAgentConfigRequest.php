<?php

declare(strict_types=1);

namespace App\Http\Requests\AI;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAiAgentConfigRequest extends FormRequest
{
    /**
     * Memastikan pemanggil memiliki izin manage_ai.
     */
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('manage_ai') ?? false;
    }

    /**
     * Aturan validasi pembaruan konfigurasi model agen 9Router.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'primary_model' => ['required', 'string', 'max:120'],
            'fallback_model' => ['nullable', 'string', 'max:120'],
            'temperature' => ['required', 'numeric', 'min:0', 'max:2'],
            'max_tokens' => ['required', 'integer', 'min:128', 'max:16384'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Pesan error validasi berbahasa Indonesia sesuai SOP.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'primary_model.required' => 'Pilih model utama untuk agen ini.',
            'temperature.required' => 'Isi nilai temperatur antara 0 sampai 2.',
            'max_tokens.required' => 'Isi batas maksimal token respons.',
            'max_tokens.min' => 'Batas token minimal 128.',
        ];
    }
}
