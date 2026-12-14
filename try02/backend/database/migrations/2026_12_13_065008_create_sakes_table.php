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
        Schema::create('sakes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sw_brand_id')->nullable()->index();
            $table->unsignedInteger('no')->unique();
            $table->string('name');
            $table->unsignedInteger('capacity');
            $table->string('area_name', 4)->nullable();
            $table->string('brewery_name')->nullable();
            $table->text('flavor')->nullable();
            $table->unsignedInteger('my_glass_price')->nullable();
            $table->unsignedInteger('market_glass_price')->nullable();
            $table->unsignedInteger('glass_price')->nullable();
            $table->unsignedInteger('go_price')->nullable();
            $table->text('comment')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sakes');
    }
};
