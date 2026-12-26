<?php

declare(strict_types=1);

namespace App\Http\Requests\Workforce;

use Illuminate\Foundation\Http\FormRequest;

class DecideHrdApprovalRequest extends FormRequest
{
    /**
     * Memastikan pemanggil memiliki izin approve_reports.
     */
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('approve_reports') ?? false;
    }

    /**
     * Aturan validasi keputusan Human-in-the-Loop HRD.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'decision' => ['required', 'string', 'in:approved,overridden,revision,violation_confirmed'],
            'points_delta' => ['required', 'integer', 'min:-50', 'max:100'],
            'reviewer_note' => ['nullable', 'string', 'max:1000'],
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
            'decision.required' => 'Pilih keputusan tinjauan HRD.',
            'decision.in' => 'Status keputusan HRD tidak valid.',
            'points_delta.required' => 'Isi perubahan poin (0 jika tanpa penalti).',
        ];
    }
}
