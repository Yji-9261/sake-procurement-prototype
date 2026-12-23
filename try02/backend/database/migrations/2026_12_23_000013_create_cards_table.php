<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained();
            $table->foreignId('sake_brand_id')->constrained();
            $table->boolean('favorite')->default(false);
            $table->timestamps();
            $table->unique(['customer_id', 'sake_brand_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cards');
    }
};
