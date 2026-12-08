<?php

namespace App\Booking\Application\Port;

enum CheckoutSessionState: string
{
    case EXPIRED = 'expired';
    case PAID = 'paid';
    case PROCESSING = 'processing';
}
