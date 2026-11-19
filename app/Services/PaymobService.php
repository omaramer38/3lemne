<?php

namespace App\Services;

use App\Models\Subscription;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class PaymobService
{
    public function createCheckoutUrl(Subscription $subscription, array $customer): string
    {
        $baseUrl = rtrim(config('services.paymob.base_url'), '/');
        $secretKey = config('services.paymob.secret_key');
        $publicKey = config('services.paymob.public_key');
        $integrationId = (int) config('services.paymob.integration_id');

        if (! $baseUrl || ! $secretKey || ! $publicKey || ! $integrationId) {
            throw new RuntimeException('Paymob is not fully configured yet.');
        }

        $amountCents = (int) round($subscription->amount * 100);

        $payload = [
            'amount' => $amountCents,
            'currency' => config('services.paymob.currency', 'EGP'),
            'payment_methods' => [$integrationId],
            'items' => [
                [
                    'name' => $subscription->plan->name,
                    'amount' => $amountCents,
                    'description' => 'Teacher subscription plan',
                    'quantity' => 1,
                ],
            ],
            'billing_data' => [
                'first_name' => $customer['first_name'],
                'last_name' => $customer['last_name'],
                'email' => $customer['email'],
                'phone_number' => $customer['phone'],
            ],
            'special_reference' => $subscription->reference,
            'notification_url' => route('checkout.webhook'),
            'redirection_url' => route('checkout.result', $subscription),
        ];

        $response = Http::acceptJson()
            ->withToken($secretKey)
            ->post("{$baseUrl}/v1/intention/", $payload)
            ->throw()
            ->json();

        $clientSecret = $response['client_secret'] ?? $response['clientSecret'] ?? null;
        $paymobOrderId = $response['id'] ?? $response['order_id'] ?? null;

        if (! $clientSecret) {
            throw new RuntimeException('Paymob did not return a checkout client secret.');
        }

        $subscription->update([
            'gateway_reference' => $paymobOrderId ? (string) $paymobOrderId : $subscription->gateway_reference,
            'gateway_response' => $response,
        ]);

        return "{$baseUrl}/unifiedcheckout/?publicKey={$publicKey}&clientSecret={$clientSecret}";
    }

    public function validateHmac(array $payload): bool
    {
        $secret = config('services.paymob.hmac_secret');
        $provided = data_get($payload, 'hmac') ?? data_get($payload, 'obj.hmac');

        if (! $secret || ! $provided) {
            return false;
        }

        $keys = [
            'amount_cents',
            'created_at',
            'currency',
            'error_occured',
            'has_parent_transaction',
            'id',
            'integration_id',
            'is_3d_secure',
            'is_auth',
            'is_capture',
            'is_refunded',
            'is_standalone_payment',
            'is_voided',
            'order.id',
            'owner',
            'pending',
            'source_data.pan',
            'source_data.sub_type',
            'source_data.type',
            'success',
        ];

        $plain = collect($keys)
            ->map(fn ($key) => (string) data_get($payload, "obj.{$key}", data_get($payload, $key, '')))
            ->implode('');

        $calculated = hash_hmac('sha512', $plain, $secret);

        return hash_equals($calculated, $provided);
    }
}
