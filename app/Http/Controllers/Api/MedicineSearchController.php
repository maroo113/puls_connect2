<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\MedicineResource;
use App\Models\Medicine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * بحث عام في الأدوية بالاسم أو المادة الفعالة مع تطبيع الحروف العربية.
 */
class MedicineSearchController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $query = trim((string) $request->query('q', ''));

        $medicines = Medicine::query()
            ->with('pharmacy')
            ->arabicSearch($query)
            ->orderBy('name')
            ->limit(100)
            ->get();

        return response()->json([
            'query' => $query,
            'count' => $medicines->count(),
            'results' => MedicineResource::collection($medicines)->resolve(),
        ]);
    }
}
