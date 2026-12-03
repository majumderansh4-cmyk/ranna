<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('food_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('name_bn')->nullable();
            $table->string('slug')->unique();
            $table->string('icon')->nullable();
            $table->string('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('food_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('food_category_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('name_bn')->nullable();
            $table->text('description')->nullable();
            $table->string('image')->nullable();
            $table->string('food_type', 20)->default('veg');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['food_category_id', 'is_active']);
        });

        Schema::create('menus', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('menu_date');
            $table->string('meal_period', 20)->default('lunch');
            $table->string('title');
            $table->text('description')->nullable();
            $table->time('cutoff_time')->nullable();
            $table->boolean('is_published')->default(false);
            $table->timestamps();

            $table->unique(['user_id', 'menu_date', 'meal_period']);
            $table->index(['menu_date', 'meal_period', 'is_published']);
        });

        Schema::create('menu_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('menu_id')->constrained()->cascadeOnDelete();
            $table->foreignId('food_item_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->decimal('price', 10, 2);
            $table->integer('available_quantity')->default(20);
            $table->integer('reserved_quantity')->default(0);
            $table->boolean('is_available')->default(true);
            $table->timestamps();

            $table->index(['menu_id', 'is_available']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_items');
        Schema::dropIfExists('menus');
        Schema::dropIfExists('food_items');
        Schema::dropIfExists('food_categories');
    }
};
