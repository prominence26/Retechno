<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('username', 40)->unique();
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->enum('role', ['buyer', 'seller', 'admin'])->default('buyer')->index();
            $table->string('phone', 20)->nullable();
            $table->timestamp('phone_verified_at')->nullable();
            $table->timestamp('suspended_at')->nullable();
            $table->boolean('demo')->default(false);
            $table->rememberToken();
            $table->timestamps();
        });
        Schema::create('user_profiles', function (Blueprint $table) {
            $table->foreignId('user_id')->primary()->constrained()->cascadeOnDelete();
            $table->string('avatar')->nullable();
            $table->text('bio')->nullable();
            $table->boolean('leaderboard')->default(false);
            $table->boolean('notifications')->default(true);
            $table->timestamps();
        });
        Schema::create('social_identities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('provider');
            $table->string('subject');
            $table->unique(['provider', 'subject']);
            $table->timestamps();
        });
        Schema::create('otp_challenges', function (Blueprint $table) {
            $table->foreignId('user_id')->primary()->constrained()->cascadeOnDelete();
            $table->string('digest', 64);
            $table->string('nonce', 64);
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->timestamp('expires_at');
            $table->timestamp('sent_at');
        });
        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });
        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
        Schema::create('cache', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->mediumText('value');
            $table->integer('expiration');
        });
        Schema::create('cache_locks', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->string('owner');
            $table->integer('expiration');
        });
        Schema::create('device_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60);
            $table->string('slug', 60)->unique();
            $table->boolean('enabled')->default(true);
            $table->timestamps();
        });
        Schema::create('device_brands', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->timestamps();
        });
        Schema::create('device_models', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_brand_id')->constrained();
            $table->foreignId('device_category_id')->constrained();
            $table->string('name', 120);
            $table->string('identifier', 120)->unique();
            $table->timestamps();
        });
        Schema::create('hardware_reference_sources', function (Blueprint $table) {
            $table->id();
            $table->string('url', 2048);
            $table->date('verified_on');
            $table->foreignId('reviewer_id')->nullable()->constrained('users');
            $table->boolean('demo')->default(false);
            $table->timestamps();
        });
        Schema::create('device_reference_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_model_id')->constrained();
            $table->foreignId('hardware_reference_source_id')->constrained();
            $table->unsignedInteger('max_ram');
            $table->json('ram_options');
            $table->json('storage_options');
            $table->json('configurations')->nullable();
            $table->string('architecture', 60);
            $table->string('serial_pattern', 220);
            $table->decimal('mass_kg', 12, 6);
            $table->decimal('carbon_kg', 12, 6);
            $table->boolean('active')->default(true);
            $table->boolean('demo')->default(false);
            $table->timestamps();
            $table->index(['device_model_id', 'active']);
        });
        Schema::create('device_listings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('seller_id')->constrained('users');
            $table->foreignId('device_reference_profile_id')->constrained();
            $table->foreignId('device_category_id')->constrained();
            $table->string('title', 150);
            $table->text('description');
            $table->string('condition', 30);
            $table->unsignedBigInteger('price');
            $table->text('serial');
            $table->string('serial_fingerprint', 64)->index();
            $table->unsignedSmallInteger('battery_health');
            $table->unsignedInteger('ram');
            $table->unsignedInteger('storage');
            $table->string('architecture', 60);
            $table->string('verification_status', 20);
            $table->enum('status', ['active', 'reserved', 'sold', 'cancelled', 'archived', 'suspended']);
            $table->string('sale_channel', 20)->nullable();
            $table->boolean('demo')->default(false);
            $table->boolean('featured')->default(false);
            $table->unsignedInteger('views')->default(0);
            $table->timestamps();
            $table->index(['status', 'verification_status', 'demo', 'created_at'], 'public_listing_index');
        });
        Schema::create('listing_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_listing_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->unsignedSmallInteger('position');
            $table->unique(['device_listing_id', 'position']);
        });
        Schema::create('listing_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_listing_id')->constrained();
            $table->foreignId('actor_id')->nullable()->constrained('users');
            $table->string('status', 20);
            $table->timestamps();
        });
        Schema::create('environmental_ledgers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_listing_id')->unique()->constrained();
            $table->decimal('waste_kg', 16, 8);
            $table->decimal('co2_kg', 16, 8);
            $table->string('formula_version');
            $table->json('reference_snapshot');
            $table->timestamps();
        });
        foreach (['saved_listings', 'product_comparisons'] as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->foreignId('device_listing_id')->constrained()->cascadeOnDelete();
                $table->primary(['user_id', 'device_listing_id']);
                $table->timestamps();
            });
        }
        Schema::create('recent_searches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('term', 100);
            $table->timestamps();
            $table->unique(['user_id', 'term']);
        });
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_id')->nullable()->constrained('users');
            $table->string('action', 80)->index();
            $table->string('subject_type', 80)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->json('details');
            $table->timestamps();
        });
    }
    public function down(): void
    {
        foreach (['audit_logs', 'recent_searches', 'product_comparisons', 'saved_listings', 'environmental_ledgers',
            'listing_status_histories', 'listing_images', 'device_listings', 'device_reference_profiles',
            'hardware_reference_sources', 'device_models', 'device_brands', 'device_categories', 'cache_locks',
            'cache', 'sessions', 'password_reset_tokens', 'otp_challenges', 'social_identities', 'user_profiles', 'users'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
