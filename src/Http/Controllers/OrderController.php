<?php

namespace Clonixdev\Billcommerce\Http\Controllers;

use Clonixdev\Billcommerce\BillcommerceClient;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class OrderController extends Controller
{
    public function __construct(protected BillcommerceClient $billing)
    {
    }

    public function index(Request $request)
    {
        return response()->json($this->billing->getOrders($request->all()));
    }

    public function show($id)
    {
        return response()->json($this->billing->getOrder($id));
    }

    public function checkout($id)
    {
        return response()->json($this->billing->checkoutOrder($id));
    }

    public function bill($id)
    {
        $data = $this->billing->billOrder($id);
        $response = [
            'success' => (bool) ($data['success'] ?? true),
            'invoice_id' => $data['invoice_id'] ?? $data['invoice']['id'] ?? null,
        ];
        if (isset($data['callback'])) {
            $response['callback'] = $data['callback'];
        }
        if (isset($data['callback_modal'])) {
            $response['callback_modal'] = $data['callback_modal'];
        }

        return response()->json($response);
    }
}
