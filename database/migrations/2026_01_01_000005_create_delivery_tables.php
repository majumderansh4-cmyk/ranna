<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('delivery_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('delivery_partner_id')->constrained('users')->cascadeOnDelete();
            $table->string('status', 20)->default('offered')->index();
            $table->timestamp('assigned_at')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('picked_up_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->decimal('distance_km', 8, 2)->nullable();
            $table->decimal('earning', 10, 2)->default(0);
            $table->timestamps();

            $table->index(['delivery_partner_id', 'status']);
        });

        Schema::create('delivery_location_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delivery_assignment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('delivery_partner_id')->constrained('users')->cascadeOnDelete();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->timestamp('recorded_at')->nullable();
            $table->timestamps();

            $table->index(['delivery_assignment_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_location_logs');
        Schema::dropIfExists('delivery_assignments');
    }
};
