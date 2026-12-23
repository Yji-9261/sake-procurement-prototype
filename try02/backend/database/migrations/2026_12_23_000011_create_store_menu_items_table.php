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
        Schema::create('store_menu_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_menu_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sake_brand_id')->nullable()->constrained();
            $table->unsignedInteger('sort_order');
            $table->string('number')->nullable();
            $table->string('name')->nullable();
            $table->char('name_key', 64)->nullable()->index();
            $table->string('area_name')->nullable();
            $table->text('flavor')->nullable();
            $table->text('comment')->nullable();
            $table->text('food_pairing')->nullable();
            $table->unsignedInteger('glass_price')->nullable();
            $table->unsignedInteger('go_price')->nullable();
            $table->unique(['store_menu_id', 'sort_order']);
            $table->index(['sake_brand_id', 'store_menu_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('store_menu_items');
    }
};
