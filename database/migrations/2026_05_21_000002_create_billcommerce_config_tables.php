<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $configs = config('billcommerce.tables.configs', 'billcommerce_configs');
        $products = config('billcommerce.tables.products', 'billcommerce_products');

        if (! Schema::hasTable($configs)) {
            Schema::create($configs, function (Blueprint $table) {
                $table->id();
                $table->string('billing_url');
                $table->string('master_token');
                $table->string('webhook_secret')->nullable();
                $table->string('default_product_id')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable($products)) {
            Schema::create($products, function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('product_id');
                $table->string('sku')->unique();
                $table->decimal('price', 10, 2);
                $table->enum('billing_cycle', ['monthly', 'yearly', 'lifetime'])->default('monthly');
                $table->json('metadata')->nullable();
                $table->boolean('is_active')->default(true);
                $table->integer('sort_order')->default(0);
                $table->timestamps();
                $table->index('is_active');
                $table->index('sku');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists(config('billcommerce.tables.products', 'billcommerce_products'));
        Schema::dropIfExists(config('billcommerce.tables.configs', 'billcommerce_configs'));
    }
};
