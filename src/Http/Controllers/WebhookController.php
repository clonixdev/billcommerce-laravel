<?php

namespace Clonixdev\Billcommerce\Http\Controllers;

use Clonixdev\Billcommerce\BillcommerceClient;
use Clonixdev\Billcommerce\Events\BillcommerceInvoicePaid;
use Clonixdev\Billcommerce\Events\BillcommerceSubscriptionCancelled;
use Clonixdev\Billcommerce\Support\WebhookSignatureValidator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;

class WebhookController extends Controller
{
    public function __invoke(Request $request, BillcommerceClient $client): JsonResponse
    {
        $payload = $request->all();
        $event = $payload['event'] ?? null;

        if (! $event) {
            return response()->json(['error' => 'Missing event'], 422);
        }

        $secret = $client->getWebhookSecret();
        if (! WebhookSignatureValidator::isValid($request, $secret)) {
            Log::warning('Billcommerce webhook signature mismatch');

            return response()->json(['error' => 'Invalid signature'], 401);
        }

        switch ($event) {
            case 'invoice.paid':
                event(new BillcommerceInvoicePaid($payload));
                break;
            case 'subscription.cancelled':
                event(new BillcommerceSubscriptionCancelled($payload));
                break;
            default:
                Log::info('Billcommerce webhook unknown event', ['event' => $event]);
        }

        return response()->json(['ok' => true]);
    }
}
