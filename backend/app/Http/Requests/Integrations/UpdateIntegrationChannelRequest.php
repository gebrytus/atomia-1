<?php

declare(strict_types=1);

namespace App\Http\Requests\Integrations;

use Illuminate\Foundation\Http\FormRequest;

class UpdateIntegrationChannelRequest extends FormRequest
{
    /**
     * Memastikan pemanggil memiliki izin manage_integrations.
     */
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('manage_integrations') ?? false;
    }

    /**
     * Aturan validasi pembaruan kanal integrasi perusahaan.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'min:3', 'max:100'],
            'webhook_endpoint' => ['nullable', 'string', 'max:255'],
            'is_active' => ['required', 'boolean'],
            'config_json' => ['nullable', 'array'],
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
            'is_active.required' => 'Status aktif kanal wajib ditentukan.',
            'name.min' => 'Nama kanal minimal 3 karakter.',
        ];
    }
}
