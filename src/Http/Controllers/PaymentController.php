<?php

namespace Clonixdev\Billcommerce\Http\Controllers;

use Clonixdev\Billcommerce\BillcommerceClient;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class PaymentController extends Controller
{
    public function __construct(protected BillcommerceClient $billing)
    {
    }

    public function index(Request $request)
    {
        return response()->json($this->billing->getPayments($request->all()));
    }

    public function show($id)
    {
        return response()->json($this->billing->getPayment($id));
    }

    public function store(Request $request)
    {
        return response()->json($this->billing->createPayment($request->all()));
    }
}
