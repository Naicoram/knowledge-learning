<?php

namespace App\Payment;

use App\Entity\Purchase;
use Stripe\StripeClient;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Stripe implementation of the payment gateway, using Stripe Checkout.
 *
 * With a test secret key (sk_test_...), Stripe runs in sandbox mode:
 * no real money is charged, test cards such as 4242 4242 4242 4242 are accepted.
 */
class StripePaymentGateway implements PaymentGatewayInterface
{
    private ?StripeClient $client = null;

    public function __construct(
        #[Autowire('%env(STRIPE_SECRET_KEY)%')]
        private readonly string $secretKey,
    ) {
    }

    public function createCheckoutSession(Purchase $purchase, string $successUrl, string $cancelUrl): CheckoutSession
    {
        // {CHECKOUT_SESSION_ID} is replaced by Stripe with the real session id.
        $separator = str_contains($successUrl, '?') ? '&' : '?';

        $session = $this->client()->checkout->sessions->create([
            'mode' => 'payment',
            'customer_email' => $purchase->getUser()?->getEmail(),
            'line_items' => [[
                'quantity' => 1,
                'price_data' => [
                    'currency' => 'eur',
                    'unit_amount' => $purchase->getAmount(),
                    'product_data' => ['name' => $purchase->getItemLabel()],
                ],
            ]],
            'success_url' => $successUrl.$separator.'session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => $cancelUrl,
            'metadata' => ['purchase_id' => (string) $purchase->getId()],
        ]);

        return new CheckoutSession($session->id, (string) $session->url);
    }

    public function isSessionPaid(string $sessionId): bool
    {
        $session = $this->client()->checkout->sessions->retrieve($sessionId);

        return 'paid' === $session->payment_status;
    }

    /**
     * The Stripe client is created on first use only,
     * so pages that do not pay never need the API key.
     */
    private function client(): StripeClient
    {
        if ('' === $this->secretKey) {
            throw new \LogicException('STRIPE_SECRET_KEY is not configured (see .env.local).');
        }

        return $this->client ??= new StripeClient($this->secretKey);
    }
}
