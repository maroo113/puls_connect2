<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\SupplyRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin SupplyRequest
 */
class SupplyRequestResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'pharmacy_id' => $this->pharmacy_id,
            'medicine_id' => $this->medicine_id,
            'quantity' => (int) $this->quantity,
            'status' => $this->status,
            'status_label' => SupplyRequest::labelFor($this->status),
            'request_date' => $this->request_date?->format('Y-m-d'),
            'pharmacy' => $this->whenLoaded('pharmacy', fn () => $this->pharmacy === null
                ? null
                : new PharmacyResource($this->pharmacy)),
            'medicine' => $this->whenLoaded('medicine', fn () => $this->medicine === null
                ? null
                : new MedicineResource($this->medicine)),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
