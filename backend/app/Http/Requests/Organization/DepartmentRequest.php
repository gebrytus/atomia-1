<?php

declare(strict_types=1);

namespace App\Http\Requests\Organization;

use App\Models\Department;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DepartmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $department = $this->route('department');
        $departmentId = $department instanceof Department ? $department->id : null;
        $companyId = $this->input('company_id', $department instanceof Department ? $department->company_id : null);

        return [
            'company_id' => [$this->isMethod('post') ? 'required' : 'sometimes', 'integer', 'exists:companies,id'],
            'branch_id' => ['sometimes', 'nullable', 'integer', 'exists:branches,id'],
            'parent_id' => ['sometimes', 'nullable', 'integer', 'exists:departments,id'],
            'head_user_id' => ['sometimes', 'nullable', 'integer', 'exists:users,id'],
            'name' => [$this->isMethod('post') ? 'required' : 'sometimes', 'string', 'max:150'],
            'code' => [
                $this->isMethod('post') ? 'required' : 'sometimes', 'string', 'max:40',
                Rule::unique('departments', 'code')->where('company_id', $companyId)->ignore($departmentId),
            ],
            'search' => ['sometimes', 'string', 'max:100'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'company_id.exists' => 'Perusahaan yang dipilih tidak ditemukan.',
            'branch_id.exists' => 'Cabang yang dipilih tidak ditemukan.',
            'parent_id.exists' => 'Departemen induk tidak ditemukan atau tidak valid.',
            'head_user_id.exists' => 'Kepala departemen yang dipilih tidak ditemukan.',
        ];
    }
}
