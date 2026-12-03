<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('label')->default('Home');
            $table->string('recipient_name');
            $table->string('phone', 20);
            $table->string('address_line');
            $table->string('area');
            $table->string('city')->default('Kolkata');
            $table->string('state')->default('West Bengal');
            $table->string('pincode', 10);
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->boolean('is_default')->default(false);
            $table->timestamps();

            $table->index(['user_id', 'is_default']);
        });

        Schema::create('customer_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('default_address_id')->nullable();
            $table->string('dietary_preferences')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('cook_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('kitchen_name');
            $table->string('tagline')->nullable();
            $table->text('bio')->nullable();
            $table->string('cuisine_type')->default('Bengali home-style');
            $table->string('cover_image')->nullable();
            $table->decimal('rating_avg', 3, 2)->default(0);
            $table->unsignedInteger('rating_count')->default(0);
            $table->decimal('service_radius_km', 5, 2)->default(5);
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('address')->nullable();
            $table->boolean('is_verified')->default(false);
            $table->boolean('is_available')->default(true);
            $table->unsignedInteger('capacity_per_day')->default(30);
            $table->decimal('commission_rate', 5, 2)->default(15);
            $table->timestamps();

            $table->index(['latitude', 'longitude']);
            $table->index(['is_verified', 'is_available']);
        });

        Schema::create('restaurant_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('cuisine')->nullable();
            $table->string('cover_image')->nullable();
            $table->string('address');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->decimal('rating_avg', 3, 2)->default(0);
            $table->unsignedInteger('rating_count')->default(0);
            $table->decimal('service_radius_km', 5, 2)->default(8);
            $table->boolean('is_verified')->default(false);
            $table->boolean('is_open')->default(true);
            $table->time('opening_time')->nullable();
            $table->time('closing_time')->nullable();
            $table->decimal('commission_rate', 5, 2)->default(12);
            $table->timestamps();

            $table->index(['latitude', 'longitude']);
            $table->index(['is_verified', 'is_open']);
        });

        Schema::create('delivery_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('vehicle_type')->default('bike');
            $table->string('vehicle_number')->nullable();
            $table->boolean('is_available')->default(false);
            $table->decimal('current_latitude', 10, 7)->nullable();
            $table->decimal('current_longitude', 10, 7)->nullable();
            $table->decimal('rating_avg', 3, 2)->default(0);
            $table->unsignedInteger('rating_count')->default(0);
            $table->unsignedInteger('total_deliveries')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_profiles');
        Schema::dropIfExists('restaurant_profiles');
        Schema::dropIfExists('cook_profiles');
        Schema::dropIfExists('customer_profiles');
        Schema::dropIfExists('user_addresses');
    }
};
