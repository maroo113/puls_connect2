<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Pharmacy;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Pharmacy
 */
class PharmacyResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'address' => $this->address,
            'phone' => $this->phone,
            'medicines_count' => $this->whenCounted('medicines'),
            'users_count' => $this->whenCounted('users'),
        ];
    }
}
