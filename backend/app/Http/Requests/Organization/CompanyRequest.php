<?php

declare(strict_types=1);

namespace App\Http\Requests\Organization;

use App\Models\Company;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CompanyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $company = $this->route('company');
        $companyId = $company instanceof Company ? $company->id : null;

        return [
            'name' => [$this->isMethod('post') ? 'required' : 'sometimes', 'string', 'max:150'],
            'code' => [
                $this->isMethod('post') ? 'required' : 'sometimes', 'string', 'max:40',
                Rule::unique('companies', 'code')->ignore($companyId),
            ],
            'timezone' => ['sometimes', 'timezone'],
            'dispatch_time' => ['sometimes', 'date_format:H:i'],
            'pull_ahead_cutoff_time' => ['sometimes', 'date_format:H:i'],
            'report_deadline_time' => ['sometimes', 'date_format:H:i'],
            'dispute_window_hours' => ['sometimes', 'integer', 'min:1', 'max:720'],
            'is_active' => ['sometimes', 'boolean'],
            'search' => ['sometimes', 'string', 'max:100'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama perusahaan wajib diisi.',
            'code.required' => 'Kode perusahaan wajib diisi.',
            'code.unique' => 'Kode perusahaan sudah digunakan.',
            'timezone.timezone' => 'Zona waktu tidak valid.',
            'dispatch_time.date_format' => 'Jam dispatch harus memakai format HH:MM.',
            'pull_ahead_cutoff_time.date_format' => 'Batas pull-ahead harus memakai format HH:MM.',
            'report_deadline_time.date_format' => 'Batas laporan harus memakai format HH:MM.',
            'dispute_window_hours.min' => 'Jendela sengketa minimal satu jam.',
        ];
    }
}
