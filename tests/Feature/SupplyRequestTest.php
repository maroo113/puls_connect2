<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Medicine;
use App\Models\Pharmacy;
use App\Models\SupplyRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupplyRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_pharmacy_creates_request_for_own_medicine(): void
    {
        $pharmacy = Pharmacy::factory()->create();
        $medicine = Medicine::factory()->lowStock()->create(['pharmacy_id' => $pharmacy->id]);

        $pharmacist = User::factory()->create([
            'role' => User::ROLE_PHARMACY,
            'pharmacy_id' => $pharmacy->id,
        ]);

        $this->actingAs($pharmacist)
            ->postJson('/api/supply-requests', [
                'medicine_id' => $medicine->id,
                'quantity' => 25,
            ])
            ->assertCreated()
            ->assertJsonPath('supply_request.status', SupplyRequest::STATUS_PENDING)
            ->assertJsonPath('supply_request.pharmacy_id', $pharmacy->id);
    }

    public function test_duplicate_open_request_is_rejected(): void
    {
        $pharmacy = Pharmacy::factory()->create();
        $medicine = Medicine::factory()->create(['pharmacy_id' => $pharmacy->id]);

        $pharmacist = User::factory()->create([
            'role' => User::ROLE_PHARMACY,
            'pharmacy_id' => $pharmacy->id,
        ]);

        SupplyRequest::factory()->create([
            'pharmacy_id' => $pharmacy->id,
            'medicine_id' => $medicine->id,
            'status' => SupplyRequest::STATUS_PENDING,
        ]);

        $this->actingAs($pharmacist)
            ->postJson('/api/supply-requests', [
                'medicine_id' => $medicine->id,
                'quantity' => 10,
            ])
            ->assertStatus(422)
            ->assertJsonPath('errors.medicine_id.0', 'يوجد طلب توريد مفتوح لهذا الدواء بالفعل');

        $this->assertSame(1, SupplyRequest::count());
    }

    public function test_pharmacy_cannot_request_medicine_of_another_pharmacy(): void
    {
        $ownPharmacy = Pharmacy::factory()->create();
        $otherPharmacy = Pharmacy::factory()->create();
        $foreignMedicine = Medicine::factory()->create(['pharmacy_id' => $otherPharmacy->id]);

        $pharmacist = User::factory()->create([
            'role' => User::ROLE_PHARMACY,
            'pharmacy_id' => $ownPharmacy->id,
        ]);

        $this->actingAs($pharmacist)
            ->postJson('/api/supply-requests', [
                'medicine_id' => $foreignMedicine->id,
                'quantity' => 10,
            ])
            ->assertForbidden();
    }

    public function test_supplier_can_accept_and_complete_request_incrementing_stock(): void
    {
        $pharmacy = Pharmacy::factory()->create();
        $medicine = Medicine::factory()->create([
            'pharmacy_id' => $pharmacy->id,
            'quantity' => 3,
        ]);

        $supplyRequest = SupplyRequest::factory()->create([
            'pharmacy_id' => $pharmacy->id,
            'medicine_id' => $medicine->id,
            'quantity' => 20,
            'status' => SupplyRequest::STATUS_PENDING,
        ]);

        $supplier = User::factory()->create(['role' => User::ROLE_SUPPLIER]);

        $this->actingAs($supplier)
            ->patchJson("/api/supply-requests/{$supplyRequest->id}/status", ['status' => 'accepted'])
            ->assertOk()
            ->assertJsonPath('supply_request.status', SupplyRequest::STATUS_ACCEPTED);

        $this->actingAs($supplier)
            ->patchJson("/api/supply-requests/{$supplyRequest->id}/status", ['status' => 'completed'])
            ->assertOk()
            ->assertJsonPath('supply_request.status', SupplyRequest::STATUS_COMPLETED);

        $this->assertSame(23, $medicine->refresh()->quantity);
    }

    public function test_request_cannot_jump_from_pending_to_completed(): void
    {
        $supplyRequest = SupplyRequest::factory()->create([
            'status' => SupplyRequest::STATUS_PENDING,
        ]);

        $supplier = User::factory()->create(['role' => User::ROLE_SUPPLIER]);

        $this->actingAs($supplier)
            ->patchJson("/api/supply-requests/{$supplyRequest->id}/status", ['status' => 'completed'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('status');

        $this->assertSame(
            SupplyRequest::STATUS_PENDING,
            $supplyRequest->refresh()->status,
        );
    }

    public function test_pharmacy_cannot_change_request_status(): void
    {
        $supplyRequest = SupplyRequest::factory()->create();

        $pharmacist = User::factory()->create([
            'role' => User::ROLE_PHARMACY,
            'pharmacy_id' => $supplyRequest->pharmacy_id,
        ]);

        $this->actingAs($pharmacist)
            ->patchJson("/api/supply-requests/{$supplyRequest->id}/status", ['status' => 'accepted'])
            ->assertForbidden();
    }
}
