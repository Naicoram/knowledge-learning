<?php

namespace App\Payment;

use App\Entity\Purchase;

/**
 * Abstraction of the payment provider (Adapter pattern).
 *
 * The application only depends on this interface: the provider (Stripe today)
 * can be replaced without touching the business code, and the purchase logic
 * can be unit-tested with a fake gateway.
 */
interface PaymentGatewayInterface
{
    /**
     * Creates a hosted checkout page for the given purchase.
     *
     * @param string $successUrl Absolute URL called after a successful payment
     *                           (the session id is appended as "session_id")
     * @param string $cancelUrl  Absolute URL called when the customer cancels
     */
    public function createCheckoutSession(Purchase $purchase, string $successUrl, string $cancelUrl): CheckoutSession;

    /**
     * Asks the provider whether the checkout session has been paid.
     */
    public function isSessionPaid(string $sessionId): bool;
}
