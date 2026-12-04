<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_read_current_user_as_null(): void
    {
        $this->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('user', null);
    }

    public function test_pharmacy_registration_creates_inactive_account_and_pharmacy(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'مسؤول صيدلية جديدة',
            'email' => 'new-pharmacy@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'pharmacy',
            'pharmacy_name' => 'صيدلية الاختبار',
            'address' => 'السويس - شارع الجيش',
            'phone' => '01000000009',
        ]);

        $response->assertCreated()
            ->assertJsonPath('user.role', 'pharmacy')
            ->assertJsonPath('user.is_active', false);

        $this->assertDatabaseHas('pharmacies', ['name' => 'صيدلية الاختبار']);

        $user = User::query()->where('email', 'new-pharmacy@example.test')->firstOrFail();

        $this->assertNotNull($user->pharmacy_id);
        $this->assertFalse($user->is_active);
    }

    public function test_supplier_registration_stays_inactive(): void
    {
        $this->postJson('/api/auth/register', [
            'name' => 'شركة توزيع جديدة',
            'email' => 'new-supplier@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'supplier',
        ])->assertCreated()->assertJsonPath('user.is_active', false);
    }

    public function test_registration_as_admin_is_rejected(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'محاولة إدارة',
            'email' => 'fake-admin@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'admin',
        ]);

        $response->assertStatus(422)->assertJsonValidationErrors('role');

        $this->assertDatabaseMissing('users', ['email' => 'fake-admin@example.test']);
    }

    public function test_pharmacy_registration_requires_pharmacy_details(): void
    {
        $this->postJson('/api/auth/register', [
            'name' => 'صيدلية ناقصة',
            'email' => 'incomplete@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'pharmacy',
        ])->assertStatus(422)->assertJsonValidationErrors(['pharmacy_name', 'address', 'phone']);
    }

    public function test_active_user_can_login_and_logout(): void
    {
        $user = User::factory()->create([
            'email' => 'active@example.test',
            'password' => 'password123',
            'role' => User::ROLE_PHARMACY,
            'is_active' => true,
        ]);

        $this->postJson('/api/auth/login', [
            'email' => 'active@example.test',
            'password' => 'password123',
        ])->assertOk()
            ->assertJsonPath('user.email', 'active@example.test');

        $this->assertAuthenticatedAs($user);

        $this->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('user.id', $user->id);

        $this->postJson('/api/auth/logout')->assertOk();

        $this->assertGuest();
    }

    public function test_login_with_wrong_password_returns_arabic_validation_error(): void
    {
        User::factory()->create([
            'email' => 'active@example.test',
            'password' => 'password123',
        ]);

        $this->postJson('/api/auth/login', [
            'email' => 'active@example.test',
            'password' => 'wrong-password',
        ])->assertStatus(422)
            ->assertJsonPath('errors.email.0', 'بيانات الدخول غير صحيحة');

        $this->assertGuest();
    }

    public function test_inactive_user_cannot_login(): void
    {
        User::factory()->inactive()->create([
            'email' => 'pending@example.test',
            'password' => 'password123',
            'role' => User::ROLE_PHARMACY,
        ]);

        $this->postJson('/api/auth/login', [
            'email' => 'pending@example.test',
            'password' => 'password123',
        ])->assertStatus(403)
            ->assertJsonPath('message', 'حسابك قيد المراجعة من قبل الإدارة');

        $this->assertGuest();
    }
}
