<?php

declare(strict_types=1);

namespace App\Http\Requests\AI;

use Illuminate\Foundation\Http\FormRequest;

class ReviewWorkloadRecommendationRequest extends FormRequest
{
    /**
     * Memastikan pemanggil berhak meninjau rekomendasi beban kerja.
     */
    public function authorize(): bool
    {
        $user = $this->user();
        if ($user === null) {
            return false;
        }

        return $user->hasAnyPermission(['manage_ai', 'manage_team_workload', 'manage_projects']);
    }

    /**
     * Aturan validasi persetujuan atau penolakan rekomendasi rebalancing.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'decision' => ['required', 'string', 'in:approved,rejected'],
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
            'decision.required' => 'Pilih keputusan persetujuan atau penolakan.',
            'decision.in' => 'Keputusan hanya boleh approved atau rejected.',
        ];
    }
}
