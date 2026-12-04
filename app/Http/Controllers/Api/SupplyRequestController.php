<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSupplyRequestRequest;
use App\Http\Requests\UpdateSupplyRequestStatusRequest;
use App\Http\Resources\SupplyRequestResource;
use App\Models\Medicine;
use App\Models\SupplyRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SupplyRequestController extends Controller
{
    /**
     * إنشاء طلب توريد لدواء تابع لصيدلية المستخدم، مع منع الطلبات المفتوحة المكررة.
     */
    public function store(StoreSupplyRequestRequest $request): JsonResponse
    {
        $this->authorize('create', SupplyRequest::class);

        /** @var User $user */
        $user = $request->user();
        $data = $request->validated();

        $medicine = Medicine::findOrFail((int) $data['medicine_id']);

        if (! $user->isAdmin() && (int) $medicine->pharmacy_id !== (int) $user->pharmacy_id) {
            abort(403, 'غير مصرح لك بالوصول');
        }

        $hasOpenRequest = SupplyRequest::query()
            ->where('medicine_id', $medicine->id)
            ->open()
            ->exists();

        if ($hasOpenRequest) {
            throw ValidationException::withMessages([
                'medicine_id' => 'يوجد طلب توريد مفتوح لهذا الدواء بالفعل',
            ]);
        }

        $supplyRequest = SupplyRequest::create([
            'pharmacy_id' => $medicine->pharmacy_id,
            'medicine_id' => $medicine->id,
            'quantity' => $data['quantity'],
            'status' => SupplyRequest::STATUS_PENDING,
            'request_date' => now()->toDateString(),
        ]);

        return response()->json([
            'message' => 'تم إرسال طلب التوريد بنجاح',
            'supply_request' => new SupplyRequestResource($supplyRequest->load(['medicine', 'pharmacy'])),
        ], 201);
    }

    /**
     * تحديث حالة الطلب من جهة شركة التوزيع.
     * إتمام الطلب يزيد كمية الدواء داخل معاملة واحدة.
     */
    public function updateStatus(
        UpdateSupplyRequestStatusRequest $request,
        SupplyRequest $supplyRequest,
    ): JsonResponse {
        $this->authorize('updateStatus', $supplyRequest);

        $status = (string) $request->validated('status');

        $allowedTransitions = match ($supplyRequest->status) {
            SupplyRequest::STATUS_PENDING => [SupplyRequest::STATUS_ACCEPTED, SupplyRequest::STATUS_REJECTED],
            SupplyRequest::STATUS_ACCEPTED => [SupplyRequest::STATUS_COMPLETED],
            default => [],
        };

        if (! in_array($status, $allowedTransitions, true)) {
            throw ValidationException::withMessages([
                'status' => sprintf(
                    'لا يمكن تغيير حالة الطلب من «%s» إلى «%s»',
                    SupplyRequest::labelFor($supplyRequest->status),
                    SupplyRequest::labelFor($status),
                ),
            ]);
        }

        if ($status === SupplyRequest::STATUS_COMPLETED) {
            DB::transaction(function () use ($supplyRequest): void {
                /** @var SupplyRequest $locked */
                $locked = SupplyRequest::query()
                    ->whereKey($supplyRequest->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($locked->status !== SupplyRequest::STATUS_ACCEPTED) {
                    throw ValidationException::withMessages([
                        'status' => 'تم تحديث حالة الطلب بالفعل، أعد تحميل الصفحة',
                    ]);
                }

                $locked->update(['status' => SupplyRequest::STATUS_COMPLETED]);

                // زيادة ذرّية لكمية المخزون بنفس كمية الطلب.
                Medicine::query()
                    ->whereKey($locked->medicine_id)
                    ->increment('quantity', $locked->quantity);
            });

            $supplyRequest->refresh();
        } else {
            $supplyRequest->update(['status' => $status]);
        }

        return response()->json([
            'message' => 'تم تحديث حالة الطلب إلى «'.SupplyRequest::labelFor($supplyRequest->status).'»',
            'supply_request' => new SupplyRequestResource($supplyRequest->load(['medicine', 'pharmacy'])),
        ]);
    }
}
