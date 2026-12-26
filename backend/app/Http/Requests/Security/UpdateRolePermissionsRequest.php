<?php

declare(strict_types=1);

namespace App\Http\Requests\Security;

use Illuminate\Foundation\Http\FormRequest;

class UpdateRolePermissionsRequest extends FormRequest
{
    /**
     * Memastikan pemanggil memiliki izin manage_rbac.
     */
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('manage_rbac') ?? false;
    }

    /**
     * Aturan validasi pembaruan daftar slug permission sebuah role.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'permissions' => ['present', 'array'],
            'permissions.*' => ['required', 'string', 'exists:permissions,slug'],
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
            'permissions.present' => 'Daftar izin wajib dikirim.',
            'permissions.array' => 'Format daftar izin harus berupa array.',
            'permissions.*.exists' => 'Salah satu kode izin tidak terdaftar di sistem.',
        ];
    }
}
