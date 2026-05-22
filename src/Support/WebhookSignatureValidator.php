<?php

namespace Clonixdev\Billcommerce\Support;

use Illuminate\Http\Request;

class WebhookSignatureValidator
{
    public static function isValid(Request $request, string $secret): bool
    {
        if ($secret === '') {
            return true;
        }

        $signature = $request->header('X-Webhook-Signature');
        $body = $request->getContent();
        $expected = 'sha256=' . hash_hmac('sha256', $body, $secret);

        return $signature && hash_equals($expected, $signature);
    }
}
