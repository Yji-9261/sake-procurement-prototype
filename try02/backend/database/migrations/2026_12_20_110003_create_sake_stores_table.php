<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sake_stores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sake_brand_id')->constrained();
            $table->foreignId('store_id')->constrained();
            $table->unsignedInteger('quantity')->default(0);
            $table->timestamp('updated_at')->nullable();
            $table->unique(['sake_brand_id', 'store_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sake_stores');
    }
};
