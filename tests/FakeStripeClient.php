<?php

namespace Tests;

use Stripe\HttpClient\ClientInterface;

// Answers Stripe API calls in tests without touching the network
class FakeStripeClient implements ClientInterface
{
    /** @var array<int, array{method: string, path: string, params: array}> */
    public array $requests = [];

    public bool $fail = false;

    public function request($method, $absUrl, $headers, $params, $hasFile, $apiMode = 'v1', $maxNetworkRetries = null)
    {
        $path = parse_url($absUrl, PHP_URL_PATH);
        $this->requests[] = ['method' => $method, 'path' => $path, 'params' => $params];

        if ($this->fail) {
            return [json_encode(['error' => ['type' => 'api_error', 'message' => 'Stripe is down']]), 500, []];
        }

        $body = match ($path) {
            '/v1/customers' => ['id' => 'cus_test', 'object' => 'customer'],
            '/v1/checkout/sessions' => ['id' => 'cs_test', 'object' => 'checkout.session', 'url' => 'https://checkout.stripe.com/c/pay/cs_test'],
            default => ['id' => 'obj_test', 'object' => 'unknown'],
        };

        return [json_encode($body), 200, []];
    }

    public function sessionParams(): ?array
    {
        return collect($this->requests)->firstWhere('path', '/v1/checkout/sessions')['params'] ?? null;
    }
}
