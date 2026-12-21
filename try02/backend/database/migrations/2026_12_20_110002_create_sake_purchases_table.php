<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sake_purchases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sake_brand_id')->constrained();
            $table->unsignedInteger('volume_ml');
            $table->unsignedInteger('retail_price')->nullable();
            $table->date('purchased_on');
            $table->index(['sake_brand_id', 'purchased_on', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sake_purchases');
    }
};
