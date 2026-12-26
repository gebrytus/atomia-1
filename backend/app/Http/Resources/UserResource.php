<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    /**
     * Mengubah model User menjadi representasi API yang aman beserta daftar izin aktif.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var User $user */
        $user = $this->resource;

        return [
            'id' => $user->id,
            'employee_code' => $user->employee_code,
            'name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'role' => $user->role ?? 'employee',
            'company_id' => $user->company_id,
            'branch_id' => $user->branch_id,
            'department_id' => $user->department_id,
            'position_id' => $user->position_id,
            'current_streak' => (int) ($user->current_streak ?? 0),
            'permissions' => $user->permissionSlugs(),
            'created_at' => $user->created_at?->toIso8601String(),
        ];
    }
}
