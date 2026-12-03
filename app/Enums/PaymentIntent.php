<?php

namespace App\Enums;

enum PaymentIntent: string
{
    case Payment = 'payment';
    case Refund = 'refund';
}
