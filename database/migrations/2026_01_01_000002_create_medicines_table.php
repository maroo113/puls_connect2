<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * جدول الأدوية. يحافظ على الجدول القديم وأعمدته إن كان موجودًا.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('medicines')) {
            Schema::table('medicines', function (Blueprint $table): void {
                if (! Schema::hasColumn('medicines', 'created_at')) {
                    $table->timestamp('created_at')->nullable();
                    $table->timestamp('updated_at')->nullable();
                }
            });

            return;
        }

        Schema::create('medicines', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('pharmacy_id')->constrained('pharmacies')->cascadeOnDelete();
            $table->string('name');
            $table->string('active')->default('');
            $table->unsignedInteger('quantity')->default(0);
            $table->decimal('price', 10, 2)->default(0);
            $table->timestamps();

            $table->index(['pharmacy_id', 'name']);
            $table->index('quantity');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medicines');
    }
};
