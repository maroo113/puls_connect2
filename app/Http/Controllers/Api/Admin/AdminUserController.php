<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateUserRoleRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AdminUserController extends Controller
{
    /**
     * كل المستخدمين، مع تصفية اختيارية بالدور وحالة التفعيل.
     */
    public function index(Request $request): JsonResponse
    {
        $query = User::query()->with('pharmacy')->latest('id');

        if ($request->filled('role')) {
            $query->where('role', (string) $request->query('role'));
        }

        $activeFilter = $request->query('is_active');

        if ($activeFilter !== null && $activeFilter !== '') {
            $query->where('is_active', filter_var($activeFilter, FILTER_VALIDATE_BOOL));
        }

        $users = $query->get();

        return response()->json([
            'count' => $users->count(),
            'users' => UserResource::collection($users)->resolve(),
        ]);
    }

    /**
     * تفعيل / إيقاف حساب صيدلية أو شركة توزيع.
     */
    public function toggleStatus(Request $request, User $user): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $this->ensureNotSelf($actor, $user, 'لا يمكنك تعديل حالة حسابك بنفسك');

        if ($user->isAdmin()) {
            throw ValidationException::withMessages([
                'user' => 'لا يمكن تعديل حالة حساب إدارة',
            ]);
        }

        $user->update(['is_active' => ! $user->is_active]);

        return response()->json([
            'message' => $user->is_active ? 'تم تفعيل الحساب' : 'تم إيقاف الحساب',
            'user' => new UserResource($user->load('pharmacy')),
        ]);
    }

    /**
     * تغيير الدور وربط الحساب بصيدلية.
     */
    public function updateRole(UpdateUserRoleRequest $request, User $user): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $this->ensureNotSelf($actor, $user, 'لا يمكنك تغيير دور حسابك بنفسك');

        $data = $request->validated();
        $role = (string) $data['role'];
        $pharmacyId = $data['pharmacy_id'] ?? null;

        if ($role === User::ROLE_PHARMACY && $pharmacyId === null) {
            throw ValidationException::withMessages([
                'pharmacy_id' => 'اختر الصيدلية المرتبطة بالحساب',
            ]);
        }

        $user->update([
            'role' => $role,
            'pharmacy_id' => $role === User::ROLE_PHARMACY ? $pharmacyId : null,
        ]);

        return response()->json([
            'message' => 'تم تحديث دور الحساب',
            'user' => new UserResource($user->load('pharmacy')),
        ]);
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $this->ensureNotSelf($actor, $user, 'لا يمكنك حذف حسابك بنفسك');

        $user->delete();

        return response()->json([
            'message' => 'تم حذف المستخدم',
        ]);
    }

    private function ensureNotSelf(User $actor, User $target, string $message): void
    {
        if ($actor->is($target)) {
            throw ValidationException::withMessages([
                'user' => $message,
            ]);
        }
    }
}
