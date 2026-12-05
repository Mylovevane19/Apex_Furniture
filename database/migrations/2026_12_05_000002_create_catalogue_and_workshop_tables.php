<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Product lines / categories configured by the administrator.
        Schema::create('product_lines', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('icon', 64)->default('fa-couch');
            $table->text('description')->nullable();
            $table->unsignedInteger('active_skus')->default(0);
            $table->unsignedInteger('avg_workshop_days')->default(14);
            $table->decimal('base_price', 12, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Workshop bays: the unit of production capacity.
        Schema::create('workshop_bays', function (Blueprint $table) {
            $table->id();
            $table->string('code', 8)->unique();           // A, B, C
            $table->string('name');                        // CNC & Milling
            $table->foreignId('lead_craftsman_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedSmallInteger('daily_capacity_hours')->default(16);
            $table->timestamps();
        });

        // Raw materials & hardware inventory.
        Schema::create('materials', function (Blueprint $table) {
            $table->id();
            $table->string('sku', 32)->unique();
            $table->string('name');
            $table->string('category', 32);                // Hardwood, Hardware, Finishing, Upholstery
            $table->string('unit', 16);                    // bd ft, lin ft, tins, pcs
            $table->decimal('on_hand', 12, 2)->default(0);
            $table->decimal('reorder_level', 12, 2)->default(0);
            $table->decimal('unit_cost', 12, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('materials');
        Schema::dropIfExists('workshop_bays');
        Schema::dropIfExists('product_lines');
    }
};
