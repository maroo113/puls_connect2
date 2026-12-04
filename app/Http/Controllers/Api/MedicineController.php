<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMedicineRequest;
use App\Http\Requests\UpdateMedicineRequest;
use App\Http\Resources\MedicineResource;
use App\Models\Medicine;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MedicineController extends Controller
{
    /**
     * إضافة دواء إلى صيدلية المستخدم الحالي فقط.
     * الإدارة تُلزم بتحديد pharmacy_id.
     */
    public function store(StoreMedicineRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $data = $request->validated();

        $pharmacyId = $user->isAdmin()
            ? ($data['pharmacy_id'] ?? null)
            : $user->pharmacy_id;

        if ($pharmacyId === null) {
            return response()->json([
                'message' => 'لا توجد صيدلية مرتبطة بحسابك. تواصل مع الإدارة.',
            ], 422);
        }

        $medicine = Medicine::create([
            'pharmacy_id' => $pharmacyId,
            'name' => $data['name'],
            'active' => $data['active'],
            'quantity' => $data['quantity'],
            'price' => $data['price'],
        ]);

        return response()->json([
            'message' => 'تمت إضافة الدواء بنجاح',
            'medicine' => new MedicineResource($medicine->load('pharmacy')),
        ], 201);
    }

    public function update(UpdateMedicineRequest $request, Medicine $medicine): JsonResponse
    {
        $this->authorize('update', $medicine);

        $medicine->update($request->validated());

        return response()->json([
            'message' => 'تم تعديل بيانات الدواء',
            'medicine' => new MedicineResource($medicine->load('pharmacy')),
        ]);
    }

    public function destroy(Request $request, Medicine $medicine): JsonResponse
    {
        $this->authorize('delete', $medicine);

        $medicine->delete();

        return response()->json([
            'message' => 'تم حذف الدواء',
        ]);
    }
}
