<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\SupplyRequestResource;
use App\Models\Medicine;
use App\Models\SupplyRequest;
use Illuminate\Http\JsonResponse;

/**
 * لوحة شركات التوزيع: كل الطلبات، عدد كل حالة، وتحليل النقص عبر الصيدليات.
 */
class SupplierDashboardController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $requests = SupplyRequest::query()
            ->with(['pharmacy', 'medicine'])
            ->latest('id')
            ->get();

        $counts = SupplyRequest::query()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $shortage = Medicine::query()
            ->selectRaw('name, count(*) as pharmacies_count, sum(quantity) as total_quantity')
            ->lowStock()
            ->groupBy('name')
            ->orderByDesc('pharmacies_count')
            ->orderBy('name')
            ->limit(10)
            ->get()
            ->map(fn (Medicine $row): array => [
                'name' => $row->name,
                'pharmacies' => (int) $row->pharmacies_count,
                'total_quantity' => (int) $row->total_quantity,
            ])
            ->values();

        return response()->json([
            'stats' => [
                'total' => $requests->count(),
                'pending' => (int) ($counts[SupplyRequest::STATUS_PENDING] ?? 0),
                'accepted' => (int) ($counts[SupplyRequest::STATUS_ACCEPTED] ?? 0),
                'rejected' => (int) ($counts[SupplyRequest::STATUS_REJECTED] ?? 0),
                'completed' => (int) ($counts[SupplyRequest::STATUS_COMPLETED] ?? 0),
            ],
            'requests' => SupplyRequestResource::collection($requests)->resolve(),
            'shortage' => $shortage,
        ]);
    }
}
