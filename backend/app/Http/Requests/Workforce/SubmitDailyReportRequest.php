<?php

declare(strict_types=1);

namespace App\Http\Requests\Workforce;

use Illuminate\Foundation\Http\FormRequest;

class SubmitDailyReportRequest extends FormRequest
{
    /**
     * Memastikan pemanggil memiliki izin mengirim laporan harian.
     */
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('submit_own_reports') ?? false;
    }

    /**
     * Aturan validasi pengiriman laporan harian dan multi-bukti.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'summary' => ['required', 'string', 'min:15', 'max:3000'],
            'work_duration_minutes' => ['nullable', 'integer', 'min:15', 'max:960'],
            'checked_criteria_ids' => ['nullable', 'array'],
            'checked_criteria_ids.*' => ['integer', 'min:1'],
            'evidences' => ['nullable', 'array'],
            'evidences.*.evidence_type' => ['required_with:evidences', 'string', 'in:github_pr,gitlab_mr,commit_url,figma,document,screenshot'],
            'evidences.*.title' => ['nullable', 'string', 'max:180'],
            'evidences.*.url_or_path' => ['required_with:evidences', 'string', 'max:1000'],
            'submitted_at' => ['nullable', 'date'],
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
            'summary.required' => 'Tulis ringkasan hasil pekerjaan hari ini.',
            'summary.min' => 'Ringkasan laporan minimal 15 karakter.',
            'evidences.*.evidence_type.in' => 'Jenis lampiran bukti tidak didukung.',
            'evidences.*.url_or_path.required_with' => 'Sertakan tautan atau path file bukti kerja.',
        ];
    }
}
