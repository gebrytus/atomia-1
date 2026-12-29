<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DepartmentResource extends JsonResource
{
    /** Convert department data and loaded hierarchy relations into its API representation.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'company_id' => $this->company_id,
            'branch_id' => $this->branch_id,
            'parent_id' => $this->parent_id,
            'head_user_id' => $this->head_user_id,
            'name' => $this->name,
            'code' => $this->code,
            'branch' => new BranchResource($this->whenLoaded('branch')),
            'parent' => new self($this->whenLoaded('parent')),
            'head' => $this->whenLoaded('head', fn () => $this->head === null ? null : [
                'id' => $this->head->id,
                'name' => $this->head->name,
            ]),
            'children_count' => $this->whenCounted('children'),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
