<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CompanyResource extends JsonResource
{
    /** Convert company policy data into its API representation.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'code' => $this->code,
            'timezone' => $this->timezone,
            'dispatch_time' => substr((string) $this->dispatch_time, 0, 5),
            'pull_ahead_cutoff_time' => substr((string) $this->pull_ahead_cutoff_time, 0, 5),
            'report_deadline_time' => substr((string) $this->report_deadline_time, 0, 5),
            'dispute_window_hours' => $this->dispute_window_hours,
            'is_active' => $this->is_active,
            'branches_count' => $this->whenCounted('branches'),
            'departments_count' => $this->whenCounted('departments'),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
