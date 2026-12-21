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
            $table->text('image_path')->nullable();
            $table->string('name_key', 64)->unique();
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
