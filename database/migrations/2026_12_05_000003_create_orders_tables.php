<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->unique();     // APX-2026-412
            $table->foreignId('client_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_line_id')->constrained()->restrictOnDelete();
            $table->foreignId('sales_manager_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('designer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('craftsman_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->text('specifications');
            $table->unsignedInteger('quantity')->default(1);
            $table->unsignedInteger('estimated_hours');
            $table->decimal('contract_value', 12, 2);
            $table->date('requested_delivery_date');
            $table->string('stage', 32)->default('design_pending')->index();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();
        });

        // Materials reserved for an order; consumed when production starts.
        Schema::create('order_materials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('material_id')->constrained()->restrictOnDelete();
            $table->decimal('quantity', 12, 2);
            $table->timestamp('consumed_at')->nullable();
            $table->timestamps();
            $table->unique(['order_id', 'material_id']);
        });

        // Allocation of an order to a workshop bay for a date window.
        Schema::create('production_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('workshop_bay_id')->constrained()->restrictOnDelete();
            $table->date('start_date');
            $table->date('end_date');
            $table->unsignedInteger('hours');
            $table->foreignId('allocated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['workshop_bay_id', 'start_date', 'end_date']);
        });

        // Blueprint / CAD revisions uploaded by designers.
        Schema::create('design_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('revision');
            $table->string('summary');
            $table->string('dimensions')->nullable();
            $table->string('joinery_finish')->nullable();
            $table->string('hardware')->nullable();
            $table->string('file_path')->nullable();
            $table->string('file_name')->nullable();
            $table->string('file_mime', 100)->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('approved_by_name')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->unique(['order_id', 'revision']);
        });

        // Audit trail of stage changes.
        Schema::create('stage_updates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('from_stage', 32)->nullable();
            $table->string('to_stage', 32);
            $table->string('note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stage_updates');
        Schema::dropIfExists('design_revisions');
        Schema::dropIfExists('production_schedules');
        Schema::dropIfExists('order_materials');
        Schema::dropIfExists('orders');
    }
};
