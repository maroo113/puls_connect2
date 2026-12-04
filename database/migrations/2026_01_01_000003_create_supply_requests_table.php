<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * جدول طلبات التوريد. يحافظ على الجدول القديم وأعمدته إن كان موجودًا.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('supply_requests')) {
            Schema::table('supply_requests', function (Blueprint $table): void {
                if (! Schema::hasColumn('supply_requests', 'created_at')) {
                    $table->timestamp('created_at')->nullable();
                    $table->timestamp('updated_at')->nullable();
                }
            });

            return;
        }

        Schema::create('supply_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('pharmacy_id')->constrained('pharmacies')->cascadeOnDelete();
            $table->foreignId('medicine_id')->constrained('medicines')->cascadeOnDelete();
            $table->unsignedInteger('quantity');
            $table->string('status', 20)->default('pending');
            $table->date('request_date');
            $table->timestamps();

            $table->index(['pharmacy_id', 'status']);
            $table->index(['medicine_id', 'status']);
            $table->index('request_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supply_requests');
    }
};
