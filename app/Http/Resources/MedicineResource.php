<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Medicine;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Medicine
 */
class MedicineResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'pharmacy_id' => $this->pharmacy_id,
            'name' => $this->name,
            'active' => $this->active,
            'quantity' => (int) $this->quantity,
            'price' => (float) $this->price,
            'status' => $this->stockStatus(),
            'pharmacy' => $this->whenLoaded('pharmacy', fn () => new PharmacyResource($this->pharmacy)),
        ];
    }
}
