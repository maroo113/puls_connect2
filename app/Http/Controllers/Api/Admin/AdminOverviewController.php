<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Medicine;
use App\Models\Pharmacy;
use App\Models\SupplyRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;

/**
 * مؤشرات لوحة الإدارة.
 */
class AdminOverviewController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $requestsByStatus = SupplyRequest::query()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return response()->json([
            'stats' => [
                'users' => User::count(),
                'pending_approvals' => User::query()
                    ->where('is_active', false)
                    ->whereIn('role', User::APPROVAL_REQUIRED_ROLES)
                    ->count(),
                'pharmacies' => Pharmacy::count(),
                'medicines' => Medicine::count(),
                'low_stock' => Medicine::lowStock()->count(),
                'supply_requests' => SupplyRequest::count(),
                'requests_by_status' => [
                    SupplyRequest::STATUS_PENDING => (int) ($requestsByStatus[SupplyRequest::STATUS_PENDING] ?? 0),
                    SupplyRequest::STATUS_ACCEPTED => (int) ($requestsByStatus[SupplyRequest::STATUS_ACCEPTED] ?? 0),
                    SupplyRequest::STATUS_REJECTED => (int) ($requestsByStatus[SupplyRequest::STATUS_REJECTED] ?? 0),
                    SupplyRequest::STATUS_COMPLETED => (int) ($requestsByStatus[SupplyRequest::STATUS_COMPLETED] ?? 0),
                ],
            ],
        ]);
    }
}
