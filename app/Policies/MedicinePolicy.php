<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Medicine;
use App\Models\User;

class MedicinePolicy
{
    /**
     * المدير يعدّل أي دواء، والصيدلية تعدّل أدوية صيدليتها فقط.
     */
    public function update(User $user, Medicine $medicine): bool
    {
        return $this->ownsMedicine($user, $medicine);
    }

    public function delete(User $user, Medicine $medicine): bool
    {
        return $this->ownsMedicine($user, $medicine);
    }

    private function ownsMedicine(User $user, Medicine $medicine): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->isPharmacy()
            && $user->pharmacy_id !== null
            && (int) $user->pharmacy_id === (int) $medicine->pharmacy_id;
    }
}
