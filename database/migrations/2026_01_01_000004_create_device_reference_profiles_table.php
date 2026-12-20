<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('device_reference_profiles', function (Blueprint $table) {
            $table->id();
            // unique makes this one-to-one: one reference profile per device model
            $table->foreignId('device_model_id')->unique()->constrained()->cascadeOnDelete();
            $table->json('ram_options');
            $table->json('storage_options');
            $table->string('architecture', 20);
            $table->decimal('mass_kg', 8, 3);
            $table->decimal('carbon_kg', 8, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('device_reference_profiles');
    }
};
