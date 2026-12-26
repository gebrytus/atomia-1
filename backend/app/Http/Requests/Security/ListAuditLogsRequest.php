<?php

declare(strict_types=1);

namespace App\Http\Requests\Security;

use Illuminate\Foundation\Http\FormRequest;

class ListAuditLogsRequest extends FormRequest
{
    /**
     * Memastikan pemanggil memiliki izin view_audit_logs.
     */
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('view_audit_logs') ?? false;
    }

    /**
     * Aturan validasi filter halaman jejak audit keamanan.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'action' => ['nullable', 'string', 'max:100'],
            'actor_user_id' => ['nullable', 'integer', 'min:1'],
            'entity_type' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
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
            'actor_user_id.integer' => 'Filter aktor harus berupa ID angka.',
            'per_page.integer' => 'Jumlah baris per halaman harus berupa angka.',
            'per_page.max' => 'Jumlah baris maksimal 100 per halaman.',
        ];
    }
}
