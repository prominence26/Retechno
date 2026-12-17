<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('carts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained();
            $table->timestamps();
        });
        Schema::create('cart_items', function (Blueprint $table) {
            $table->foreignId('cart_id')->constrained()->cascadeOnDelete();
            $table->foreignId('device_listing_id')->constrained();
            $table->primary(['cart_id', 'device_listing_id']);
        });
        Schema::create('addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained();
            $table->text('destination');
            $table->timestamps();
        });
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('buyer_id')->constrained('users');
            $table->string('status', 24)->index();
            $table->unsignedBigInteger('total');
            $table->text('destination');
            $table->timestamp('reservation_expires_at')->nullable()->index();
            $table->timestamps();
        });
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained();
            $table->foreignId('device_listing_id')->constrained();
            $table->foreignId('seller_id')->constrained('users');
            $table->unsignedBigInteger('price');
            $table->string('status', 24)->index();
            $table->timestamp('completed_at')->nullable()->index();
            $table->unique(['order_id', 'device_listing_id']);
        });
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained();
            $table->string('reference', 80)->unique();
            $table->string('provider_reference')->nullable()->unique();
            $table->string('checkout_url', 2048)->nullable();
            $table->string('provider', 30);
            $table->unsignedBigInteger('amount');
            $table->string('status', 24);
            $table->boolean('simulated');
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });
        Schema::create('payment_webhook_events', function (Blueprint $table) {
            $table->id();
            $table->string('event_id')->unique();
            $table->foreignId('payment_id')->constrained();
            $table->string('status', 24);
            $table->timestamps();
        });
        Schema::create('wallet_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained();
            $table->timestamps();
        });
        Schema::create('wallet_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wallet_account_id')->constrained();
            $table->foreignId('order_id')->nullable()->unique()->constrained();
            $table->bigInteger('amount');
            $table->string('kind', 30);
            $table->string('status', 20);
            $table->boolean('simulated')->default(true);
            $table->timestamps();
        });
        Schema::create('payment_methods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained();
            $table->string('kind', 30);
            $table->string('label', 70);
            $table->unique(['user_id', 'kind']);
            $table->timestamps();
        });
        Schema::create('shipments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_item_id')->unique()->constrained();
            $table->string('courier', 100);
            $table->string('tracking_number', 100);
            $table->timestamps();
        });
        Schema::create('conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_listing_id')->constrained();
            $table->foreignId('buyer_id')->constrained('users');
            $table->foreignId('seller_id')->constrained('users');
            $table->string('status', 20)->default('open');
            $table->unique(['device_listing_id', 'buyer_id']);
            $table->timestamps();
        });
        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained();
            $table->foreignId('sender_id')->constrained('users');
            $table->text('body');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->index(['conversation_id', 'read_at', 'id']);
        });
        Schema::create('seller_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_item_id')->unique()->constrained();
            $table->foreignId('seller_id')->constrained('users');
            $table->foreignId('buyer_id')->constrained('users');
            $table->unsignedSmallInteger('rating');
            $table->text('body');
            $table->timestamps();
        });
        Schema::create('listing_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_listing_id')->constrained();
            $table->foreignId('reporter_id')->constrained('users');
            $table->string('reason', 60);
            $table->text('details');
            $table->string('status', 20)->default('open');
            $table->unique(['device_listing_id', 'reporter_id']);
            $table->timestamps();
        });
        Schema::create('support_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained();
            $table->string('subject', 120);
            $table->text('body');
            $table->text('reply')->nullable();
            $table->string('status', 20)->default('open');
            $table->timestamps();
        });
    }
    public function down(): void
    {
        foreach (['support_requests', 'listing_reports', 'seller_reviews', 'messages', 'conversations', 'shipments',
            'payment_methods', 'wallet_transactions', 'wallet_accounts', 'payment_webhook_events', 'payments',
            'order_items', 'orders', 'addresses', 'cart_items', 'carts'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
