<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cook_leaves', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cook_id')->constrained('users')->cascadeOnDelete();
            $table->date('start_date');
            $table->date('end_date');
            $table->text('reason')->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->text('admin_note')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['cook_id', 'status']);
        });

        Schema::create('replacement_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cook_leave_id')->constrained()->cascadeOnDelete();
            $table->foreignId('original_cook_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('replacement_cook_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('subscription_meal_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 20)->default('offered')->index();
            $table->decimal('compensation', 10, 2)->default(0);
            $table->text('note')->nullable();
            $table->timestamps();

            $table->index(['replacement_cook_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('replacement_assignments');
        Schema::dropIfExists('cook_leaves');
    }
};
