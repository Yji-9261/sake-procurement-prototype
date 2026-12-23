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
        Schema::create('sw_brand_flavor', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sw_flavor_tag_id')->constrained('sw_flavor_tags')->cascadeOnDelete();
            $table->foreignId('sw_brand_id')->constrained('sw_brands')->cascadeOnDelete();
            $table->unique(['sw_brand_id', 'sw_flavor_tag_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sw_brand_flavor');
    }
};
