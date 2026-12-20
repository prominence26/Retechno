<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('device_models', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_category_id')->constrained();
            $table->string('brand', 60);
            $table->string('name', 100);
            $table->timestamps();
            $table->unique(['brand', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('device_models');
    }
};
