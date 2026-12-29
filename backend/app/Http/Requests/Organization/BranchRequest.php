<?php

declare(strict_types=1);

namespace App\Http\Requests\Organization;

use App\Models\Branch;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BranchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $branch = $this->route('branch');
        $branchId = $branch instanceof Branch ? $branch->id : null;
        $companyId = $this->input('company_id', $branch instanceof Branch ? $branch->company_id : null);

        return [
            'company_id' => [$this->isMethod('post') ? 'required' : 'sometimes', 'integer', 'exists:companies,id'],
            'name' => [$this->isMethod('post') ? 'required' : 'sometimes', 'string', 'max:150'],
            'code' => [
                $this->isMethod('post') ? 'required' : 'sometimes', 'string', 'max:40',
                Rule::unique('branches', 'code')->where('company_id', $companyId)->ignore($branchId),
            ],
            'address' => ['sometimes', 'nullable', 'string', 'max:10000'],
            'latitude' => ['sometimes', 'nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['sometimes', 'nullable', 'numeric', 'between:-180,180'],
            'geofence_radius_meters' => ['sometimes', 'integer', 'min:1', 'max:10000'],
            'is_headquarters' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
            'search' => ['sometimes', 'string', 'max:100'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'company_id.exists' => 'Perusahaan yang dipilih tidak ditemukan.',
            'latitude.between' => 'Latitude harus berada di antara -90 dan 90.',
            'longitude.between' => 'Longitude harus berada di antara -180 dan 180.',
            'geofence_radius_meters.max' => 'Radius geofence maksimal 10.000 meter.',
        ];
    }
}
