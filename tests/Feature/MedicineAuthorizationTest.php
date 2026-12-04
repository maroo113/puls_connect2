<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Medicine;
use App\Models\Pharmacy;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MedicineAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_reach_pharmacy_endpoints(): void
    {
        $this->getJson('/api/pharmacy/dashboard')->assertUnauthorized();
        $this->postJson('/api/medicines', [])->assertUnauthorized();
    }

    public function test_pharmacy_cannot_update_medicine_of_another_pharmacy(): void
    {
        $ownerPharmacy = Pharmacy::factory()->create();
        $otherPharmacy = Pharmacy::factory()->create();

        $medicine = Medicine::factory()->create(['pharmacy_id' => $ownerPharmacy->id]);

        $intruder = User::factory()->create([
            'role' => User::ROLE_PHARMACY,
            'pharmacy_id' => $otherPharmacy->id,
        ]);

        $this->actingAs($intruder)
            ->putJson("/api/medicines/{$medicine->id}", $this->payload())
            ->assertForbidden();

        $this->actingAs($intruder)
            ->deleteJson("/api/medicines/{$medicine->id}")
            ->assertForbidden();

        $this->assertDatabaseHas('medicines', ['id' => $medicine->id, 'quantity' => $medicine->quantity]);
    }

    public function test_pharmacy_owner_can_add_and_update_own_medicine(): void
    {
        $pharmacy = Pharmacy::factory()->create();

        $pharmacist = User::factory()->create([
            'role' => User::ROLE_PHARMACY,
            'pharmacy_id' => $pharmacy->id,
        ]);

        $created = $this->actingAs($pharmacist)
            ->postJson('/api/medicines', $this->payload())
            ->assertCreated()
            ->assertJsonPath('medicine.pharmacy_id', $pharmacy->id);

        $medicineId = $created->json('medicine.id');

        $this->actingAs($pharmacist)
            ->putJson("/api/medicines/{$medicineId}", ['quantity' => 9] + $this->payload())
            ->assertOk()
            ->assertJsonPath('medicine.quantity', 9);
    }

    public function test_admin_can_manage_any_medicine(): void
    {
        $medicine = Medicine::factory()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->putJson("/api/medicines/{$medicine->id}", $this->payload())
            ->assertOk();

        $this->actingAs($admin)
            ->deleteJson("/api/medicines/{$medicine->id}")
            ->assertOk();

        $this->assertDatabaseMissing('medicines', ['id' => $medicine->id]);
    }

    public function test_supplier_and_regular_user_cannot_manage_medicines(): void
    {
        $medicine = Medicine::factory()->create();

        $supplier = User::factory()->create(['role' => User::ROLE_SUPPLIER]);
        $regularUser = User::factory()->create(['role' => User::ROLE_USER]);

        $this->actingAs($supplier)
            ->postJson('/api/medicines', $this->payload())
            ->assertForbidden();

        $this->actingAs($regularUser)
            ->getJson('/api/pharmacy/dashboard')
            ->assertForbidden();
    }

    public function test_suspended_user_is_blocked_by_active_middleware(): void
    {
        $pharmacy = Pharmacy::factory()->create();

        $suspended = User::factory()->create([
            'role' => User::ROLE_PHARMACY,
            'pharmacy_id' => $pharmacy->id,
            'is_active' => false,
        ]);

        $this->actingAs($suspended)
            ->getJson('/api/pharmacy/dashboard')
            ->assertForbidden()
            ->assertJsonPath('message', 'حسابك قيد المراجعة من قبل الإدارة');
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(): array
    {
        return [
            'name' => 'باراسيتامول',
            'active' => 'باراسيتامول',
            'quantity' => 12,
            'price' => 25.5,
        ];
    }
}
