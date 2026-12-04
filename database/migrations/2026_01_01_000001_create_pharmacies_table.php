<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * جدول الصيدليات. إن كان الجدول موجودًا مسبقًا (النسخة القديمة من api.php)
 * يُترك كما هو مع إضافة الأعمدة الناقصة فقط، حتى لا تُفقد أي بيانات.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pharmacies')) {
            Schema::table('pharmacies', function (Blueprint $table): void {
                if (! Schema::hasColumn('pharmacies', 'created_at')) {
                    $table->timestamp('created_at')->nullable();
                    $table->timestamp('updated_at')->nullable();
                }
            });

            return;
        }

        Schema::create('pharmacies', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('address')->nullable();
            $table->string('phone', 30)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pharmacies');
    }
};
