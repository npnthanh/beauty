<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('role')->default('customer');
            $t->string('phone')->nullable();
            $t->boolean('active')->default(true);
        });
        Schema::create('jaju_categories', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->string('slug')->unique();
            $t->foreignId('parent_id')->nullable()->constrained('jaju_categories')->nullOnDelete();
            $t->text('description')->nullable(); $t->string('image')->nullable(); $t->integer('sort')->default(0); $t->boolean('active')->default(true); $t->timestamps();
        });
        Schema::create('jaju_brands', function (Blueprint $t) {
            $t->id(); $t->string('name')->unique(); $t->string('origin')->nullable(); $t->text('description')->nullable(); $t->timestamps();
        });
        Schema::create('jaju_products', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->string('slug')->unique();
            $t->foreignId('category_id')->constrained('jaju_categories')->restrictOnDelete();
            $t->foreignId('brand_id')->nullable()->constrained('jaju_brands')->nullOnDelete();
            $t->text('excerpt')->nullable(); $t->text('description'); $t->text('ingredients')->nullable(); $t->text('usage')->nullable();
            $t->string('image'); $t->text('gallery')->nullable(); $t->string('status')->default('draft');
            $t->boolean('featured')->default(false); $t->integer('sort')->default(0); $t->timestamps();
        });
        Schema::create('jaju_variants', function (Blueprint $t) {
            $t->id(); $t->foreignId('product_id')->constrained('jaju_products')->cascadeOnDelete();
            $t->string('name'); $t->string('sku')->unique(); $t->unsignedInteger('price'); $t->unsignedInteger('compare_price')->nullable();
            $t->unsignedInteger('stock')->default(0); $t->unsignedInteger('low_stock')->default(5); $t->string('image')->nullable(); $t->timestamps();
        });
        Schema::create('jaju_addresses', function (Blueprint $t) {
            $t->id(); $t->foreignId('user_id')->constrained()->cascadeOnDelete(); $t->string('name'); $t->string('phone');
            $t->string('line1'); $t->string('city'); $t->string('region')->nullable(); $t->string('postal')->nullable(); $t->string('country', 2); $t->timestamps();
        });
        Schema::create('jaju_coupons', function (Blueprint $t) {
            $t->id(); $t->string('code')->unique(); $t->string('type'); $t->unsignedInteger('value'); $t->unsignedInteger('min_order')->default(0);
            $t->unsignedInteger('limit')->default(100); $t->unsignedInteger('used')->default(0); $t->date('starts_at')->nullable(); $t->date('ends_at')->nullable(); $t->boolean('active')->default(true); $t->timestamps();
        });
        Schema::create('jaju_orders', function (Blueprint $t) {
            $t->id(); $t->string('number')->unique(); $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('checkout_token')->unique(); $t->string('email'); $t->string('name'); $t->string('phone'); $t->text('address');
            $t->string('country', 2); $t->string('currency', 3); $t->decimal('exchange_rate', 12, 4)->default(1);
            $t->unsignedInteger('subtotal'); $t->unsignedInteger('discount')->default(0); $t->unsignedInteger('shipping'); $t->unsignedInteger('total');
            $t->string('coupon_code')->nullable(); $t->string('status')->default('pending'); $t->string('payment_status')->default('unpaid');
            $t->string('payment_method'); $t->unsignedInteger('paid_amount')->default(0); $t->unsignedInteger('refunded_amount')->default(0);
            $t->string('carrier')->nullable(); $t->string('tracking')->nullable(); $t->text('note')->nullable(); $t->text('internal_note')->nullable();
            $t->timestamps(); $t->index(['status', 'created_at']); $t->index('email');
        });
        Schema::create('jaju_order_items', function (Blueprint $t) {
            $t->id(); $t->foreignId('order_id')->constrained('jaju_orders')->cascadeOnDelete();
            $t->foreignId('variant_id')->nullable()->constrained('jaju_variants')->nullOnDelete();
            $t->string('name'); $t->string('variant'); $t->string('sku'); $t->string('image'); $t->unsignedInteger('price'); $t->unsignedInteger('quantity');
        });
        Schema::create('jaju_returns', function (Blueprint $t) {
            $t->id(); $t->foreignId('order_id')->unique()->constrained('jaju_orders')->restrictOnDelete();
            $t->text('reason'); $t->string('status')->default('requested'); $t->text('admin_note')->nullable(); $t->boolean('restocked')->default(false); $t->timestamps();
        });
        Schema::create('jaju_transactions', function (Blueprint $t) {
            $t->id(); $t->foreignId('order_id')->constrained('jaju_orders')->restrictOnDelete();
            $t->string('type'); $t->unsignedInteger('amount'); $t->string('reference')->nullable(); $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); $t->timestamps();
        });
        Schema::create('jaju_inventory', function (Blueprint $t) {
            $t->id(); $t->foreignId('variant_id')->nullable()->constrained('jaju_variants')->nullOnDelete();
            $t->string('sku'); $t->integer('change'); $t->string('reason'); $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); $t->timestamps();
        });
        Schema::create('jaju_posts', function (Blueprint $t) {
            $t->id(); $t->string('title'); $t->string('slug')->unique(); $t->string('type')->default('article');
            $t->string('image')->nullable(); $t->text('excerpt')->nullable(); $t->longText('body'); $t->boolean('published')->default(false); $t->timestamps();
        });
        Schema::create('jaju_contacts', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->string('email'); $t->string('phone')->nullable(); $t->string('subject'); $t->text('message');
            $t->string('status')->default('new'); $t->text('admin_note')->nullable(); $t->timestamps();
        });
        Schema::create('jaju_banners', function (Blueprint $t) {
            $t->id(); $t->string('title'); $t->text('subtitle')->nullable(); $t->string('image'); $t->string('link')->default('/shop');
            $t->string('button')->default('Khám phá ngay'); $t->boolean('active')->default(true); $t->integer('sort')->default(0); $t->timestamps();
        });
        Schema::create('jaju_menus', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->string('url'); $t->integer('sort')->default(0); $t->boolean('active')->default(true); $t->timestamps();
        });
        Schema::create('jaju_settings', function (Blueprint $t) { $t->string('key')->primary(); $t->text('value')->nullable(); });
        Schema::create('jaju_audits', function (Blueprint $t) {
            $t->id(); $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); $t->string('action'); $t->string('subject'); $t->text('detail')->nullable(); $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['audits','settings','menus','banners','contacts','posts','inventory','transactions','returns','order_items','orders','coupons','addresses','variants','products','brands','categories'] as $name) Schema::dropIfExists('jaju_'.$name);
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['role','phone','active']));
    }
};
