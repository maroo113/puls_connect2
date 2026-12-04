<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Medicine;
use App\Models\Pharmacy;
use Illuminate\Http\JsonResponse;

/**
 * إحصائيات عامة متاحة للزوار وكل الأدوار.
 */
class StatsController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return response()->json([
            'pharmacies' => Pharmacy::count(),
            'medicines' => Medicine::count(),
            'low_stock' => Medicine::lowStock()->count(),
        ]);
    }
}
