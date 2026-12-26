<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PayloadResource extends JsonResource
{
    /**
     * Mengubah struktur data domain tervalidasi menjadi payload JSON standar API Resource.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        if (is_array($this->resource)) {
            return $this->resource;
        }

        if (is_object($this->resource)) {
            return (array) $this->resource;
        }

        return ['value' => $this->resource];
    }
}
