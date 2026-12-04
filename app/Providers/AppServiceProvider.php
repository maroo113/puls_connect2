<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\Medicine;
use App\Models\SupplyRequest;
use App\Policies\MedicinePolicy;
use App\Policies\SupplyRequestPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::policy(Medicine::class, MedicinePolicy::class);
        Gate::policy(SupplyRequest::class, SupplyRequestPolicy::class);
    }
}
