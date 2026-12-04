<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\SupplyRequest;
use App\Models\User;

class SupplyRequestPolicy
{
    /**
     * إنشاء طلب توريد متاح للصيدلية (لصيدليتها) وللإدارة.
     */
    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isPharmacy();
    }

    /**
     * تغيير حالة الطلب متاح لشركات التوزيع وللإدارة فقط.
     */
    public function updateStatus(User $user, SupplyRequest $supplyRequest): bool
    {
        return $user->isAdmin() || $user->isSupplier();
    }
}
