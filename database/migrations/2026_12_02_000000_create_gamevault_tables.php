<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 17)->nullable()->unique();
            $table->string('city', 100)->nullable();
            $table->string('avatar')->nullable();
            $table->string('role', 16)->default('customer');
            $table->timestamp('consented_at')->nullable();
        });
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
        });
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained();
            $table->string('name', 140);
            $table->text('description');
            $table->string('publisher', 100)->nullable();
            $table->unsignedInteger('price');
            $table->unsignedInteger('stock');
            $table->unsignedSmallInteger('min_players');
            $table->unsignedSmallInteger('max_players');
            $table->unsignedSmallInteger('play_time');
            $table->unsignedTinyInteger('age');
            $table->unsignedTinyInteger('difficulty');
            $table->string('image')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['is_active', 'category_id']);
        });
        Schema::create('favorites', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->primary(['user_id', 'product_id']);
        });
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->text('body');
            $table->boolean('is_visible')->default(true);
            $table->timestamps();
            $table->unique(['user_id', 'product_id']);
        });
        Schema::create('cart_items', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('quantity');
            $table->primary(['user_id', 'product_id']);
        });
        Schema::create('promocodes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->unsignedTinyInteger('percent');
            $table->date('valid_from')->nullable();
            $table->date('valid_until')->nullable();
            $table->boolean('is_active')->default(true);
        });
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained();
            $table->foreignId('promocode_id')->nullable()->constrained();
            $table->uuid('checkout_key');
            $table->string('status', 20)->default('placed');
            $table->unsignedBigInteger('subtotal');
            $table->unsignedBigInteger('promo_discount');
            $table->unsignedInteger('points_used');
            $table->unsignedInteger('points_earned');
            $table->string('delivery_method', 16);
            $table->string('delivery_address')->nullable();
            $table->unsignedInteger('delivery_cost');
            $table->unsignedBigInteger('total');
            $table->timestamp('consented_at');
            $table->timestamps();
            $table->unique(['user_id', 'checkout_key']);
        });
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained();
            $table->string('product_name', 140);
            $table->unsignedInteger('unit_price');
            $table->unsignedSmallInteger('quantity');
        });
        Schema::create('bonus_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained();
            $table->foreignId('order_id')->constrained();
            $table->integer('points');
            $table->string('kind', 16);
            $table->timestamp('created_at');
            $table->unique(['order_id', 'kind']);
        });
    }

    public function down(): void
    {
        foreach (['bonus_entries', 'order_items', 'orders', 'promocodes', 'cart_items', 'reviews', 'favorites', 'products', 'categories'] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['phone']);
            $table->dropColumn(['phone', 'city', 'avatar', 'role', 'consented_at']);
        });
    }
};
