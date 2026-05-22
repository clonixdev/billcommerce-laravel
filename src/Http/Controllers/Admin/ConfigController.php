<?php

namespace Clonixdev\Billcommerce\Http\Controllers\Admin;

use Clonixdev\Billcommerce\Models\BillcommerceConfig;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class ConfigController extends Controller
{
    public function index()
    {
        $class = config('billcommerce.models.config');
        $config = $class::first();

        if (! $config) {
            $config = $class::create([
                'billing_url' => config('billcommerce.url'),
                'master_token' => config('billcommerce.master_token'),
                'webhook_secret' => config('billcommerce.webhook_secret'),
                'default_product_id' => null,
                'is_active' => false,
            ]);
        }

        return $config;
    }

    public function update(Request $request)
    {
        $class = config('billcommerce.models.config');
        $config = $class::first() ?? new $class();

        $validated = $request->validate([
            'billing_url' => 'required|url',
            'master_token' => 'required|string',
            'webhook_secret' => 'nullable|string',
            'default_product_id' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        $config->fill($validated);
        $config->save();

        app(\Clonixdev\Billcommerce\BillcommerceClient::class)->refreshConfig();

        return $config;
    }
}
