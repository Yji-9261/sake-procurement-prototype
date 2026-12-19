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
        Schema::create('sake_store', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sake_id')->constrained()->cascadeOnDelete();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->unique(['sake_id', 'store_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sake_store');
    }
};
