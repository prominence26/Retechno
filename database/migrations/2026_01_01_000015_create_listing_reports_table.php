<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('listing_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_listing_id')->constrained();
            $table->foreignId('reporter_id')->constrained('users');
            $table->string('reason', 20);
            $table->text('details');
            $table->string('status', 20)->default('open');
            $table->timestamps();
            $table->unique(['device_listing_id', 'reporter_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('listing_reports');
    }
};
