<?php

declare(strict_types=1);

namespace App\Http\Requests\AI;

use Illuminate\Foundation\Http\FormRequest;

class StoreAiPromptRequest extends FormRequest
{
    /**
     * Memastikan pemanggil memiliki izin manage_ai.
     */
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('manage_ai') ?? false;
    }

    /**
     * Aturan validasi pembuatan versi baru template prompt agen.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'agent_key' => ['required', 'string', 'in:planner,auditor,messenger,analyst,mediator,sp_drafter'],
            'system_prompt' => ['required', 'string', 'min:20'],
            'user_prompt_template' => ['required', 'string', 'min:5'],
            'activate' => ['sometimes', 'boolean'],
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
            'agent_key.required' => 'Pilih agen yang akan diberi versi prompt baru.',
            'agent_key.in' => 'Kode agen tidak valid.',
            'system_prompt.required' => 'Tulis instruksi sistem minimal 20 karakter.',
            'system_prompt.min' => 'Instruksi sistem minimal 20 karakter.',
            'user_prompt_template.required' => 'Tulis template prompt pengguna.',
        ];
    }
}
