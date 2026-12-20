<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_comparisons', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('device_listing_id')->constrained()->cascadeOnDelete();
            $table->primary(['user_id', 'device_listing_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_comparisons');
    }
};
