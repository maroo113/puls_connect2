<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\MedicineResource;
use App\Http\Resources\PharmacyResource;
use App\Http\Resources\SupplyRequestResource;
use App\Models\Medicine;
use App\Models\Pharmacy;
use App\Models\SupplyRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * لوحة الصيدلية: بيانات الصيدلية الحالية، المخزون، التنبيهات، وطلبات التوريد.
 * الإدارة تستطيع تمرير pharmacy_id لعرض أي صيدلية.
 */
class PharmacyDashboardController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $pharmacyId = $user->pharmacy_id;

        if ($user->isAdmin() && $request->filled('pharmacy_id')) {
            $pharmacyId = (int) $request->query('pharmacy_id');
        }

        if ($pharmacyId === null) {
            return response()->json([
                'message' => 'لا توجد صيدلية مرتبطة بحسابك. تواصل مع الإدارة.',
            ], 422);
        }

        $pharmacy = Pharmacy::query()
            ->with(['medicines' => fn ($query) => $query->orderBy('name')])
            ->find($pharmacyId);

        if ($pharmacy === null) {
            abort(404, 'الصيدلية غير موجودة');
        }

        $requests = SupplyRequest::query()
            ->with('medicine')
            ->where('pharmacy_id', $pharmacy->id)
            ->latest('id')
            ->get();

        $medicines = $pharmacy->medicines;
        $alerts = $medicines->filter(fn (Medicine $medicine): bool => $medicine->isLowStock())->values();

        return response()->json([
            'pharmacy' => new PharmacyResource($pharmacy),
            'stats' => [
                'inventory' => $medicines->count(),
                'available' => $medicines->filter(fn (Medicine $medicine): bool => ! $medicine->isLowStock())->count(),
                'low_stock' => $alerts->count(),
                'open_requests' => $requests->whereIn('status', SupplyRequest::OPEN_STATUSES)->count(),
            ],
            'inventory' => MedicineResource::collection($medicines)->resolve(),
            'alerts' => MedicineResource::collection($alerts)->resolve(),
            'requests' => SupplyRequestResource::collection($requests)->resolve(),
            // قائمة الصيدليات لمبدّل الصيدلية، للإدارة فقط.
            'pharmacies' => $user->isAdmin()
                ? PharmacyResource::collection(Pharmacy::withCount('medicines')->orderBy('name')->get())->resolve()
                : [],
        ]);
    }
}
