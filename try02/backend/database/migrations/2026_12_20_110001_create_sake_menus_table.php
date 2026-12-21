<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sake_menus', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sake_brand_id')->unique()->constrained();
            $table->unsignedBigInteger('sw_brand_id')->nullable()->index();
            $table->text('flavor')->nullable();
            foreach (['my_glass_price', 'market_glass_price', 'glass_price', 'go_price'] as $price) {
                $table->unsignedInteger($price)->nullable();
            }
            $table->text('comment')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sake_menus');
    }
};
