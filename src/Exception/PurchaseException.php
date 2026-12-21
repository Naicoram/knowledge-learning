<?php

namespace App\Exception;

/**
 * Thrown when a purchase is refused (account not activated, item already owned,
 * payment not confirmed...). The message is safe to display to the user.
 */
class PurchaseException extends \DomainException
{
}
