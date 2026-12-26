<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AiAgentConfigResource extends JsonResource
{
    /**
     * Mengubah konfigurasi satu agen AI menjadi representasi JSON standar API.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'agent_key' => $this['agent_key'],
            'display_name' => $this['display_name'],
            'primary_model' => $this['primary_model'],
            'fallback_model' => $this['fallback_model'],
            'temperature' => (float) $this['temperature'],
            'max_tokens' => (int) $this['max_tokens'],
            'native_json_mode' => (bool) ($this['native_json_mode'] ?? false),
            'is_active' => (bool) ($this['is_active'] ?? true),
            'active_prompt_version' => $this['active_prompt_version'] ?? 1,
        ];
    }
}
