<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sake_brands', function (Blueprint $table) {
            $table->id();
            $table->softDeletes();
            $table->unsignedInteger('number')->unique();
            $table->unsignedInteger('stock')->default(0);
            $table->foreignId('sw_brand_id')->nullable()->constrained('sw_brands')->nullOnDelete();
            $table->string('front_label_path')->nullable();
            $table->string('back_label_path')->nullable();
            $table->text('flavor')->nullable();
            $table->text('comment')->nullable();
            $table->text('food_pairing')->nullable();
            foreach (['market_glass_price', 'my_glass_price', 'glass_price', 'go_price'] as $price) {
                $table->unsignedInteger($price)->nullable();
            }
            $table->char('name_key', 64)->unique();
            $table->string('name');
            $table->string('area_name', 4)->nullable();
            $table->string('brewery_name')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sake_brands');
    }
};
