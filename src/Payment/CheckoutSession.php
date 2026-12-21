<?php

namespace App\Payment;

/**
 * Result of a checkout creation: the payment provider's session id
 * and the URL where the customer must be redirected to pay.
 */
final class CheckoutSession
{
    public function __construct(
        public readonly string $id,
        public readonly string $url,
    ) {
    }
}
