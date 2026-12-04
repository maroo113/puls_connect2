<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Medicine;
use App\Models\Pharmacy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_stats_endpoint_returns_public_counters(): void
    {
        $pharmacy = Pharmacy::factory()->create();
        Medicine::factory()->create(['pharmacy_id' => $pharmacy->id, 'quantity' => 30]);
        Medicine::factory()->create(['pharmacy_id' => $pharmacy->id, 'quantity' => 2]);

        $this->getJson('/api/stats')
            ->assertOk()
            ->assertJsonPath('pharmacies', 1)
            ->assertJsonPath('medicines', 2)
            ->assertJsonPath('low_stock', 1);
    }

    public function test_search_matches_medicine_name_with_arabic_normalization(): void
    {
        $pharmacy = Pharmacy::factory()->create(['name' => 'صيدلية الشفاء']);
        Medicine::factory()->create([
            'pharmacy_id' => $pharmacy->id,
            'name' => 'أموكسيسيلين',
            'active' => 'أموكسيسيلين',
        ]);

        // بدون همزة: أ → ا
        $this->getJson('/api/medicines/search?q=اموكسيسيلين')
            ->assertOk()
            ->assertJsonPath('count', 1)
            ->assertJsonPath('results.0.pharmacy.name', 'صيدلية الشفاء');
    }

    public function test_search_matches_active_ingredient_and_taa_marbuta(): void
    {
        $pharmacy = Pharmacy::factory()->create();

        Medicine::factory()->create([
            'pharmacy_id' => $pharmacy->id,
            'name' => 'فيتامين سي',
            'active' => 'حمض الأسكوربيك',
        ]);

        Medicine::factory()->create([
            'pharmacy_id' => $pharmacy->id,
            'name' => 'حبه لقاح',
            'active' => 'مادة أخرى',
        ]);

        // الأسكوربيك → الاسكوربيك
        $this->getJson('/api/medicines/search?q=الاسكوربيك')
            ->assertOk()
            ->assertJsonPath('count', 1);

        // حبة/حبه: ة → ه
        $this->getJson('/api/medicines/search?q=حبه لقاح')
            ->assertOk()
            ->assertJsonPath('count', 1);
    }

    public function test_search_without_results_returns_empty_list(): void
    {
        $this->getJson('/api/medicines/search?q=دواء-غير-موجود')
            ->assertOk()
            ->assertJsonPath('count', 0)
            ->assertJsonCount(0, 'results');
    }
}
