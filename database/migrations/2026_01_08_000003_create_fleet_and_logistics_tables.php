<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('system_settings', function (Blueprint $table): void {
            $table->string('key', 100)->primary();
            $table->string('value', 255);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('package_categories', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 32)->unique(); // seco, frio, congelado
            $table->string('name', 80);
            $table->string('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('trucks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('country_id')->constrained('countries')->restrictOnDelete();
            $table->foreignId('driver_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('route_id')->nullable()->constrained('routes')->nullOnDelete();
            $table->string('plate_number', 32)->unique();
            $table->string('model', 100)->nullable();
            $table->decimal('max_weight_lb', 10, 2);
            $table->decimal('max_weight_kg', 10, 2);
            $table->unsignedInteger('max_packages');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['driver_id', 'is_active']);
            $table->index(['country_id', 'is_active']);
        });

        Schema::create('trips', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('type', 32)->default('international'); // international | local_delivery
            $table->foreignId('origin_country_id')->constrained('countries')->restrictOnDelete();
            $table->foreignId('destination_country_id')->constrained('countries')->restrictOnDelete();
            $table->foreignId('truck_id')->nullable()->constrained('trucks')->nullOnDelete();
            $table->foreignId('route_id')->nullable()->constrained('routes')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 32)->default('pendiente'); // pendiente | iniciado | en_camino | completado
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'type']);
            $table->index(['truck_id', 'status']);
            $table->index(['origin_country_id', 'destination_country_id']);
        });

        Schema::create('packages', function (Blueprint $table): void {
            $table->id();
            $table->string('tracking_code', 40)->unique();
            $table->foreignId('category_id')->constrained('package_categories')->restrictOnDelete();
            $table->foreignId('sender_id')->constrained('customers')->restrictOnDelete();
            $table->foreignId('recipient_id')->constrained('customers')->restrictOnDelete();
            $table->foreignId('origin_country_id')->constrained('countries')->restrictOnDelete();
            $table->foreignId('destination_country_id')->constrained('countries')->restrictOnDelete();
            $table->foreignId('current_country_id')->constrained('countries')->restrictOnDelete();
            $table->foreignId('trip_id')->nullable()->constrained('trips')->nullOnDelete();
            $table->foreignId('truck_id')->nullable()->constrained('trucks')->nullOnDelete();
            $table->decimal('weight_lb', 10, 3);
            $table->decimal('weight_kg', 10, 3);
            $table->decimal('rate_per_lb', 10, 2);
            $table->decimal('total_price', 12, 2);
            $table->string('description', 255)->nullable();
            $table->string('status', 40)->default('received');
            $table->timestamps();

            $table->index(['current_country_id', 'status']);
            $table->index(['trip_id', 'status']);
            $table->index(['truck_id', 'status']);
            $table->index(['category_id', 'status']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('packages');
        Schema::dropIfExists('trips');
        Schema::dropIfExists('trucks');
        Schema::dropIfExists('package_categories');
        Schema::dropIfExists('system_settings');
    }
};
