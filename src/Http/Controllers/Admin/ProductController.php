<?php

namespace Clonixdev\Billcommerce\Http\Controllers\Admin;

use Clonixdev\Billcommerce\BillcommerceClient;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $class = config('billcommerce.models.product');
        $query = $class::orderByDesc('id');

        if ($request->boolean('active_only')) {
            $query->active();
        }

        return response()->json($query->paginate($request->integer('limit', 20)));
    }

    public function select()
    {
        $class = config('billcommerce.models.product');
        $models = $class::active()->get();
        $results = [];

        foreach ($models as $model) {
            $results[] = [
                'id' => $model->id,
                'text' => $model->name . ' - $' . $model->price . '/' . $model->billing_cycle,
                'product_id' => $model->product_id,
                'sku' => $model->sku,
                'price' => $model->price,
                'billing_cycle' => $model->billing_cycle,
                'metadata' => $model->metadata,
            ];
        }

        return response()->json([
            'results' => $results,
            'pagination' => ['more' => false],
        ]);
    }

    public function sync(BillcommerceClient $client)
    {
        if (! $client->isConfigured()) {
            return response()->json([
                'success' => false,
                'message' => 'Configuración de facturación no disponible',
            ], 422);
        }

        $class = config('billcommerce.models.product');
        $remote = $client->getProductsWithMasterToken();
        $products = $remote['data'] ?? (is_array($remote) ? $remote : []);
        $created = 0;
        $updated = 0;

        foreach ($products as $product) {
            $productId = $product['id'];
            $existing = $class::where('product_id', $productId)->first();
            $isSubscription = $product['is_subscription'] ?? 1;

            $data = [
                'name' => $product['title'] ?? 'Sin nombre',
                'product_id' => $productId,
                'sku' => $product['sku'] ?? 'product-' . substr($productId, 0, 8),
                'price' => floatval($product['price'] ?? 0),
                'billing_cycle' => $isSubscription ? 'monthly' : 'lifetime',
                'is_active' => ($product['status'] ?? 1) == 1,
                'metadata' => [
                    'type' => $product['type'] ?? null,
                    'is_subscription' => $isSubscription,
                ],
                'sort_order' => $existing?->sort_order ?? 0,
            ];

            if ($existing) {
                $existing->update($data);
                $updated++;
            } else {
                $class::create($data);
                $created++;
            }
        }

        return response()->json([
            'success' => true,
            'message' => "Sincronización completada: {$created} creados, {$updated} actualizados",
            'created' => $created,
            'updated' => $updated,
        ]);
    }

    public function store(Request $request)
    {
        $class = config('billcommerce.models.product');
        $table = config('billcommerce.tables.products');

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'product_id' => 'required|string|max:255',
            'sku' => "required|string|max:100|unique:{$table},sku",
            'price' => 'required|numeric|min:0',
            'billing_cycle' => 'required|in:monthly,yearly,lifetime',
            'metadata' => 'nullable|array',
            'is_active' => 'boolean',
            'sort_order' => 'integer|min:0',
        ]);

        return $class::create($validated);
    }

    public function update(Request $request, $id)
    {
        $class = config('billcommerce.models.product');
        $table = config('billcommerce.tables.products');
        $model = $class::findOrFail($id);

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'product_id' => 'sometimes|string|max:255',
            'sku' => "sometimes|string|max:100|unique:{$table},sku,{$id}",
            'price' => 'sometimes|numeric|min:0',
            'billing_cycle' => 'sometimes|in:monthly,yearly,lifetime',
            'metadata' => 'nullable|array',
            'is_active' => 'boolean',
            'sort_order' => 'integer|min:0',
        ]);

        $model->update($validated);

        return $model;
    }

    public function destroy($id)
    {
        $class = config('billcommerce.models.product');
        $class::findOrFail($id)->delete();

        return response()->json(['success' => true]);
    }
}
