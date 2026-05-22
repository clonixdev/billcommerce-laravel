<?php

namespace Clonixdev\Billcommerce\Http\Controllers;

use Clonixdev\Billcommerce\BillcommerceClient;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class InvoiceController extends Controller
{
    public function __construct(protected BillcommerceClient $billing)
    {
    }

    public function index(Request $request)
    {
        return response()->json($this->billing->getInvoices($request->all()));
    }

    public function show($id)
    {
        return response()->json($this->billing->getInvoice($id));
    }

    public function store(Request $request)
    {
        return response()->json($this->billing->createInvoice($request->all()));
    }

    public function checkout($id)
    {
        return response()->json($this->billing->checkoutInvoice($id));
    }
}
