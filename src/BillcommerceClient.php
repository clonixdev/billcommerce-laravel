<?php

namespace Clonixdev\Billcommerce;

use Clonixdev\Billcommerce\Models\BillcommerceConfig;
use Clonixdev\Billcommerce\Models\BillcommerceToken;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;

class BillcommerceClient
{
    protected string $baseUrl = '';
    protected string $masterToken = '';
    protected ?BillcommerceConfig $dbConfig = null;

    public function __construct()
    {
        $this->loadConfig();
    }

    public function refreshConfig(): void
    {
        $this->loadConfig();
    }

    protected function loadConfig(): void
    {
        $configClass = config('billcommerce.models.config');
        $dbConfig = $configClass::getActive();

        if ($dbConfig) {
            $this->baseUrl = rtrim($dbConfig->billing_url, '/') . '/api/v1';
            $this->masterToken = (string) $dbConfig->master_token;
            $this->dbConfig = $dbConfig;
        } else {
            $this->baseUrl = rtrim((string) config('billcommerce.url'), '/') . '/api/v1';
            $this->masterToken = (string) config('billcommerce.master_token');
        }
    }

    public function getDbConfig(): ?BillcommerceConfig
    {
        return $this->dbConfig;
    }

    public function isConfigured(): bool
    {
        $url = (string) config('billcommerce.url');

        return $url !== '' && $this->masterToken !== '';
    }

    public function getWebhookSecret(): string
    {
        return (string) ($this->dbConfig?->webhook_secret ?? config('billcommerce.webhook_secret', ''));
    }

    public function getWebhookUrl(): string
    {
        $path = trim(config('billcommerce.webhook_path', 'api/v1/webhooks/billcommerce'), '/');

        return rtrim((string) config('app.url'), '/') . '/' . $path;
    }

    protected function resolveUser(?Authenticatable $user = null): Authenticatable
    {
        $user = $user ?? Auth::user();

        if (! $user) {
            abort(403, 'Usuario no autenticado.');
        }

        return $user;
    }

    protected function request(string $method, string $endpoint, array $data = [], ?Authenticatable $user = null)
    {
        $user = $this->resolveUser($user);
        $tokenClass = config('billcommerce.models.token');
        $billingToken = $this->getValidToken($user);

        $response = Http::withToken($billingToken->token)
            ->acceptJson()
            ->withoutVerifying()
            ->$method("{$this->baseUrl}/{$endpoint}", $data);

        if ($response->status() === 401) {
            $billingToken = $this->generateBillingToken($user);
            $response = Http::withToken($billingToken->token)
                ->acceptJson()
                ->withoutVerifying()
                ->$method("{$this->baseUrl}/{$endpoint}", $data);
        }

        if ($response->failed()) {
            abort($response->status(), $response->body());
        }

        return $response->json();
    }

    protected function getValidToken(Authenticatable $user): BillcommerceToken
    {
        $tokenClass = config('billcommerce.models.token');

        $token = $tokenClass::query()
            ->where('user_id', $user->getAuthIdentifier())
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->latest()
            ->first();

        if (! $token) {
            $token = $this->generateBillingToken($user);
        }

        return $token;
    }

    protected function generateBillingToken(Authenticatable $user): BillcommerceToken
    {
        $tokenClass = config('billcommerce.models.token');

        $response = Http::withToken($this->masterToken)
            ->acceptJson()
            ->withoutVerifying()
            ->post("{$this->baseUrl}/integration-tokens", [
                'name' => $user->name ?? 'User',
                'email' => $user->email ?? '',
                'external_id' => (string) $user->getAuthIdentifier(),
                'role' => $this->resolveUserRole($user),
            ]);

        if ($response->failed()) {
            abort($response->status(), 'No se pudo generar token de facturación: ' . $response->body());
        }

        $json = $response->json();

        return $tokenClass::create([
            'user_id' => $user->getAuthIdentifier(),
            'bill_user_id' => $json['internal_id'] ?? null,
            'token' => $json['token'],
            'expires_at' => now()->addDays(30),
        ]);
    }

    protected function resolveUserRole(Authenticatable $user): string
    {
        if (method_exists($user, 'getRoleNameAttribute') || isset($user->role_name)) {
            return (string) ($user->role_name ?? 'client');
        }

        if (property_exists($user, 'role_name')) {
            return (string) $user->role_name;
        }

        return 'client';
    }

    public function getOrders(array $params = [], ?Authenticatable $user = null)
    {
        return $this->request('GET', 'orders', $params, $user);
    }

    public function getOrder($id, ?Authenticatable $user = null)
    {
        return $this->request('GET', "orders/{$id}", [], $user);
    }

    public function createOrder(array $data, ?Authenticatable $user = null)
    {
        return $this->request('POST', 'orders', $data, $user);
    }

    public function checkoutOrder($id, ?Authenticatable $user = null)
    {
        return $this->request('POST', "orders/{$id}/checkout", [], $user);
    }

    public function billOrder($id, ?Authenticatable $user = null)
    {
        return $this->request('POST', "orders/{$id}/bill", [], $user);
    }

    public function createOrderAndCheckout(array $orderPayload, ?Authenticatable $user = null): array
    {
        $order = $this->createOrder($orderPayload, $user);
        $orderId = is_array($order) ? ($order['id'] ?? null) : ($order->id ?? null);

        if (! $orderId) {
            abort(502, 'Failed to create order');
        }

        $checkout = $this->checkoutOrder($orderId, $user);

        return [
            'order_id' => $orderId,
            'checkout' => $checkout,
        ];
    }

    public function getInvoices(array $params = [], ?Authenticatable $user = null)
    {
        return $this->request('GET', 'invoices', $params, $user);
    }

    public function getInvoice($id, ?Authenticatable $user = null)
    {
        return $this->request('GET', "invoices/{$id}", [], $user);
    }

    public function createInvoice(array $data, ?Authenticatable $user = null)
    {
        return $this->request('POST', 'invoices', $data, $user);
    }

    public function checkoutInvoice($id, ?Authenticatable $user = null)
    {
        return $this->request('POST', "invoices/{$id}/checkout", [], $user);
    }

    public function getPayments(array $params = [], ?Authenticatable $user = null)
    {
        return $this->request('GET', 'payments', $params, $user);
    }

    public function getPayment($id, ?Authenticatable $user = null)
    {
        return $this->request('GET', "payments/{$id}", [], $user);
    }

    public function createPayment(array $data, ?Authenticatable $user = null)
    {
        return $this->request('POST', 'payments', $data, $user);
    }

    public function getProducts(array $params = [], ?Authenticatable $user = null)
    {
        return $this->request('GET', 'products', $params, $user);
    }

    public function getProductsWithMasterToken(array $params = [])
    {
        $response = Http::withToken($this->masterToken)
            ->acceptJson()
            ->withoutVerifying()
            ->get("{$this->baseUrl}/products", $params);

        if ($response->failed()) {
            abort($response->status(), 'Error al obtener productos: ' . $response->body());
        }

        return $response->json();
    }
}
