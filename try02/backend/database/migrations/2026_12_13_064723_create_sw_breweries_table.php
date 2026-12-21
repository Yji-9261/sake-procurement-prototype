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
        Schema::create('sw_breweries', function (Blueprint $table) {
            $table->unsignedBigInteger('id')->primary();
            $table->foreignId('sw_area_id')->constrained('sw_areas')->cascadeOnDelete();
            $table->string('name', 64);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sw_breweries');
    }
};
