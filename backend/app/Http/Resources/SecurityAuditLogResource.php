<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SecurityAuditLogResource extends JsonResource
{
    /**
     * Mengubah model SecurityAuditLog menjadi representasi JSON standar API.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'action' => $this->action,
            'entity_type' => $this->entity_type,
            'entity_id' => $this->entity_id,
            'ip_address' => $this->ip_address,
            'user_agent' => $this->user_agent,
            'before_state' => $this->before_state,
            'after_state' => $this->after_state,
            'actor' => $this->whenLoaded('actor', fn (): ?array => $this->actor !== null ? [
                'id' => $this->actor->id,
                'name' => $this->actor->name,
                'username' => $this->actor->username,
                'email' => $this->actor->email,
                'role' => $this->actor->role,
            ] : null),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
