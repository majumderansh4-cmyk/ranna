<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('food_requests', function (Blueprint $table) {
            $table->id();
            $table->string('request_number')->unique();
            $table->foreignId('customer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('provider_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('meal_period', 20)->default('lunch');
            $table->date('requested_date');
            $table->time('requested_time')->nullable();
            $table->string('dish_name');
            $table->text('description')->nullable();
            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('offered_price', 10, 2)->nullable();
            $table->decimal('proposed_price', 10, 2)->nullable();
            $table->decimal('final_price', 10, 2)->nullable();
            $table->string('status', 30)->default('pending')->index();
            $table->unsignedInteger('advance_hours')->default(12);
            $table->text('customer_note')->nullable();
            $table->text('cook_note')->nullable();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->index(['customer_id', 'status']);
            $table->index(['provider_id', 'status']);
        });

        Schema::create('food_request_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('food_request_id')->constrained()->cascadeOnDelete();
            $table->string('dish_name');
            $table->unsignedInteger('quantity')->default(1);
            $table->string('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('food_request_items');
        Schema::dropIfExists('food_requests');
    }
};
