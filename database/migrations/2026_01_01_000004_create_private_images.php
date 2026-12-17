<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('private_images', function (Blueprint $table) {
            $table->string('path')->primary();
            $table->longText('encoded');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('private_images');
    }
};
