<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePharmacyRequest;
use App\Http\Resources\PharmacyResource;
use App\Models\Pharmacy;
use Illuminate\Http\JsonResponse;

class AdminPharmacyController extends Controller
{
    public function index(): JsonResponse
    {
        $pharmacies = Pharmacy::query()
            ->withCount(['medicines', 'users'])
            ->orderBy('name')
            ->get();

        return response()->json([
            'count' => $pharmacies->count(),
            'pharmacies' => PharmacyResource::collection($pharmacies)->resolve(),
        ]);
    }

    public function store(StorePharmacyRequest $request): JsonResponse
    {
        $pharmacy = Pharmacy::create($request->validated());

        return response()->json([
            'message' => 'تمت إضافة الصيدلية بنجاح',
            'pharmacy' => new PharmacyResource($pharmacy->loadCount(['medicines', 'users'])),
        ], 201);
    }

    public function destroy(Pharmacy $pharmacy): JsonResponse
    {
        $pharmacy->delete();

        return response()->json([
            'message' => 'تم حذف الصيدلية',
        ]);
    }
}
