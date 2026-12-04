<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\Pharmacy;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * تسجيل حساب جديد: مستخدم / صيدلية / شركة توزيع.
     * لا يمكن التسجيل كمدير، وحسابات الصيدليات وشركات التوزيع تحتاج موافقة الإدارة.
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $data = $request->validated();
        $role = (string) $data['role'];

        $user = DB::transaction(function () use ($data, $role): User {
            $pharmacyId = null;

            if ($role === User::ROLE_PHARMACY) {
                $pharmacyId = Pharmacy::create([
                    'name' => $data['pharmacy_name'],
                    'address' => $data['address'],
                    'phone' => $data['phone'],
                ])->id;
            }

            return User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'role' => $role,
                'pharmacy_id' => $pharmacyId,
                'is_active' => ! in_array($role, User::APPROVAL_REQUIRED_ROLES, true),
            ]);
        });

        $message = $user->is_active
            ? 'تم إنشاء الحساب بنجاح، يمكنك تسجيل الدخول الآن'
            : 'تم إنشاء الحساب بنجاح، وهو قيد المراجعة من قبل الإدارة';

        return response()->json([
            'message' => $message,
            'user' => new UserResource($user->load('pharmacy')),
        ], 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->only('email', 'password');

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => 'بيانات الدخول غير صحيحة',
            ]);
        }

        $request->session()->regenerate();

        /** @var User $user */
        $user = $request->user();

        if (! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return response()->json([
                'message' => 'حسابك قيد المراجعة من قبل الإدارة',
            ], 403);
        }

        return response()->json([
            'message' => 'تم تسجيل الدخول بنجاح',
            'user' => new UserResource($user->load('pharmacy')),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json([
            'message' => 'تم تسجيل الخروج بنجاح',
        ]);
    }

    /**
     * بيانات الحساب الحالي، أو null للزائر.
     */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'user' => $user === null
                ? null
                : new UserResource($user->load('pharmacy')),
        ]);
    }
}
