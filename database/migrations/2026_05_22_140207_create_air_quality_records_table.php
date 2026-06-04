<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('air_quality_records', function (Blueprint $table) {
            $table->id();
            $table->string('country')->nullable();
            $table->string('city')->nullable();
            $table->integer('aqi_value');
            $table->string('aqi_category');
            $table->integer('co_aqi_value')->nullable();
            $table->string('co_aqi_category')->nullable();
            $table->integer('ozone_aqi_value')->nullable();
            $table->string('ozone_aqi_category')->nullable();
            $table->integer('no2_aqi_value')->nullable();
            $table->string('no2_aqi_category')->nullable();
            $table->integer('pm25_aqi_value')->nullable();
            $table->string('pm25_aqi_category')->nullable();
            $table->decimal('lat', 11, 8);
            $table->decimal('lng', 11, 8);
            $table->timestamps();

            // High performance query index mappings
            $table->index('aqi_category');
            $table->index(['lat', 'lng']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('air_quality_records');
    }
};