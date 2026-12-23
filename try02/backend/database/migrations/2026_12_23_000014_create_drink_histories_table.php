<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('drink_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('card_id')->constrained();
            $table->foreignId('store_id')->nullable()->constrained();
            $table->string('source');
            $table->date('drunk_on');
            $table->date('qr_drunk_on')->nullable()->storedAs("CASE WHEN source = 'qr' THEN drunk_on ELSE NULL END");
            $table->unique(['card_id', 'qr_drunk_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('drink_histories');
    }
};
