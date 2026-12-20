<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('device_listings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('seller_id')->constrained('users');
            $table->foreignId('device_model_id')->constrained();
            $table->string('title', 150);
            $table->text('description');
            $table->string('condition', 20);
            $table->unsignedBigInteger('price');
            $table->unsignedInteger('ram');
            $table->unsignedInteger('storage');
            $table->string('architecture', 20);
            $table->unsignedTinyInteger('battery_health');
            $table->string('status', 20)->default('active')->index();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('device_listings');
    }
};
