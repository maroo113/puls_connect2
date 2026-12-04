<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Medicine;
use App\Models\Pharmacy;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_cannot_access_admin_endpoints(): void
    {
        $pharmacist = User::factory()->create(['role' => User::ROLE_PHARMACY]);

        $this->actingAs($pharmacist)
            ->getJson('/api/admin/overview')
            ->assertForbidden()
            ->assertJsonPath('message', 'غير مصرح لك بالوصول');
    }

    public function test_overview_returns_network_counters(): void
    {
        $pharmacies = Pharmacy::factory()->count(2)->create();

        Medicine::factory()->count(3)->create([
            'pharmacy_id' => $pharmacies->first()->id,
            'quantity' => 1,
        ]);

        User::factory()->create([
            'role' => User::ROLE_PHARMACY,
            'is_active' => false,
        ]);

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->getJson('/api/admin/overview')
            ->assertOk()
            ->assertJsonPath('stats.pharmacies', 2)
            ->assertJsonPath('stats.medicines', 3)
            ->assertJsonPath('stats.pending_approvals', 1);
    }

    public function test_admin_approves_pending_account(): void
    {
        $pending = User::factory()->inactive()->create(['role' => User::ROLE_SUPPLIER]);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->patchJson("/api/admin/users/{$pending->id}/toggle-status")
            ->assertOk()
            ->assertJsonPath('user.is_active', true)
            ->assertJsonPath('message', 'تم تفعيل الحساب');

        $this->assertTrue($pending->refresh()->is_active);
    }

    public function test_admin_cannot_suspend_self_or_another_admin(): void
    {
        $admin = User::factory()->admin()->create();
        $otherAdmin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->patchJson("/api/admin/users/{$admin->id}/toggle-status")
            ->assertStatus(422);

        $this->actingAs($admin)
            ->patchJson("/api/admin/users/{$otherAdmin->id}/toggle-status")
            ->assertStatus(422);

        $this->assertTrue($otherAdmin->refresh()->is_active);
    }

    public function test_admin_can_change_role_and_link_pharmacy(): void
    {
        $admin = User::factory()->admin()->create();
        $pharmacy = Pharmacy::factory()->create();
        $user = User::factory()->create(['role' => User::ROLE_USER]);

        $this->actingAs($admin)
            ->patchJson("/api/admin/users/{$user->id}/role", [
                'role' => User::ROLE_PHARMACY,
                'pharmacy_id' => $pharmacy->id,
            ])
            ->assertOk()
            ->assertJsonPath('user.role', User::ROLE_PHARMACY)
            ->assertJsonPath('user.pharmacy_id', $pharmacy->id);

        $this->actingAs($admin)
            ->patchJson("/api/admin/users/{$user->id}/role", [
                'role' => User::ROLE_PHARMACY,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('pharmacy_id');
    }

    public function test_admin_can_delete_user_but_not_self(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create(['role' => User::ROLE_USER]);

        $this->actingAs($admin)
            ->deleteJson("/api/admin/users/{$admin->id}")
            ->assertStatus(422);

        $this->actingAs($admin)
            ->deleteJson("/api/admin/users/{$user->id}")
            ->assertOk();

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    public function test_admin_manages_pharmacies(): void
    {
        $admin = User::factory()->admin()->create();

        $created = $this->actingAs($admin)
            ->postJson('/api/admin/pharmacies', [
                'name' => 'صيدلية الإدارة',
                'address' => 'القاهرة',
                'phone' => '01111111111',
            ])
            ->assertCreated();

        $pharmacyId = $created->json('pharmacy.id');

        $this->actingAs($admin)
            ->getJson('/api/admin/pharmacies')
            ->assertOk()
            ->assertJsonPath('count', 1);

        $this->actingAs($admin)
            ->deleteJson("/api/admin/pharmacies/{$pharmacyId}")
            ->assertOk();

        $this->assertDatabaseMissing('pharmacies', ['id' => $pharmacyId]);
    }

    public function test_users_list_can_be_filtered(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->create(['role' => User::ROLE_SUPPLIER, 'is_active' => true]);
        User::factory()->create(['role' => User::ROLE_SUPPLIER, 'is_active' => false]);

        $this->actingAs($admin)
            ->getJson('/api/admin/users?role=supplier&is_active=0')
            ->assertOk()
            ->assertJsonPath('count', 1)
            ->assertJsonPath('users.0.is_active', false);
    }
}
