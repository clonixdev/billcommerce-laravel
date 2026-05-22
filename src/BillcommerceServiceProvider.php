<?php

namespace Clonixdev\Billcommerce;

use Clonixdev\Billcommerce\Http\Controllers\Admin\ConfigController;
use Clonixdev\Billcommerce\Http\Controllers\Admin\ProductController;
use Clonixdev\Billcommerce\Http\Controllers\InvoiceController;
use Clonixdev\Billcommerce\Http\Controllers\OrderController;
use Clonixdev\Billcommerce\Http\Controllers\PaymentController;
use Clonixdev\Billcommerce\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class BillcommerceServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/billcommerce.php', 'billcommerce');

        $this->app->singleton(BillcommerceClient::class, function () {
            return new BillcommerceClient();
        });
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__ . '/../config/billcommerce.php' => config_path('billcommerce.php'),
        ], 'billcommerce-config');

        $this->publishes([
            __DIR__ . '/../database/migrations' => database_path('migrations'),
        ], 'billcommerce-migrations');

        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');

        if (config('billcommerce.routes.enabled', true)) {
            $this->registerRoutes();
        }
    }

    protected function registerRoutes(): void
    {
        $prefix = trim(config('billcommerce.routes.prefix', 'api/v1'), '/');
        $middleware = config('billcommerce.routes.middleware', ['api', 'auth:sanctum']);
        $webhookMiddleware = config('billcommerce.routes.webhook_middleware', ['api']);

        Route::group(['prefix' => $prefix, 'middleware' => $webhookMiddleware], function () {
            Route::post('webhooks/billcommerce', WebhookController::class)->name('billcommerce.webhooks');
            $legacy = trim(config('billcommerce.legacy_webhook_path', ''), '/');
            if ($legacy !== '' && $legacy !== 'api/v1/webhooks/billcommerce') {
                Route::post('webhooks/billing', WebhookController::class)->name('billcommerce.webhooks.legacy');
            }
        });

        Route::group(['prefix' => $prefix, 'middleware' => $middleware], function () {
            Route::prefix('billing')->name('billcommerce.billing.')->group(function () {
                Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
                Route::get('orders/{id}', [OrderController::class, 'show'])->name('orders.show');
                Route::post('orders/{id}/checkout', [OrderController::class, 'checkout'])->name('orders.checkout');
                Route::post('orders/{id}/bill', [OrderController::class, 'bill'])->name('orders.bill');

                Route::get('invoices', [InvoiceController::class, 'index'])->name('invoices.index');
                Route::get('invoices/{id}', [InvoiceController::class, 'show'])->name('invoices.show');
                Route::post('invoices', [InvoiceController::class, 'store'])->name('invoices.store');
                Route::post('invoices/{id}/checkout', [InvoiceController::class, 'checkout'])->name('invoices.checkout');

                Route::get('payments', [PaymentController::class, 'index'])->name('payments.index');
                Route::get('payments/{id}', [PaymentController::class, 'show'])->name('payments.show');
                Route::post('payments', [PaymentController::class, 'store'])->name('payments.store');
            });

            Route::prefix('admin/billcommerce')->name('billcommerce.admin.')->group(function () {
                Route::get('config', [ConfigController::class, 'index'])->name('config.index');
                Route::put('config', [ConfigController::class, 'update'])->name('config.update');

                Route::get('products', [ProductController::class, 'index'])->name('products.index');
                Route::get('products/select', [ProductController::class, 'select'])->name('products.select');
                Route::post('products/sync', [ProductController::class, 'sync'])->name('products.sync');
                Route::post('products', [ProductController::class, 'store'])->name('products.store');
                Route::put('products/{id}', [ProductController::class, 'update'])->name('products.update');
                Route::delete('products/{id}', [ProductController::class, 'destroy'])->name('products.destroy');
            });
        });
    }
}
