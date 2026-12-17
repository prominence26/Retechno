<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('environmental_ledgers', function (Blueprint $table) {
            $table->decimal('waste_kg', 18, 10)->change();
            $table->decimal('co2_kg', 18, 10)->change();
        });
    }

    public function down(): void
    {
        Schema::table('environmental_ledgers', function (Blueprint $table) {
            $table->decimal('waste_kg', 16, 8)->change();
            $table->decimal('co2_kg', 16, 8)->change();
        });
    }
};
