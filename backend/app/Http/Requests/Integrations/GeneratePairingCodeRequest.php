<?php

declare(strict_types=1);

namespace App\Http\Requests\Integrations;

use Illuminate\Foundation\Http\FormRequest;

class GeneratePairingCodeRequest extends FormRequest
{
    /**
     * Mengizinkan setiap pengguna terautentikasi membuat kode pairing akunnya sendiri.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Aturan validasi pembuatan kode pairing 6 digit.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'channel_type' => ['required', 'string', 'in:telegram_bot,whatsapp_bot,github,gitlab'],
            'external_identifier' => ['nullable', 'string', 'max:120'],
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
            'channel_type.required' => 'Pilih jenis kanal yang ingin dihubungkan.',
            'channel_type.in' => 'Jenis kanal hanya mendukung Telegram, WhatsApp, GitHub, atau GitLab.',
        ];
    }
}
