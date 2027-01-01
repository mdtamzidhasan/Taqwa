<?php

namespace App\Enums;

enum PaymentGateway: string
{
    case Bkash = 'bkash';
    case Texon = 'texon';
    case Manual = 'manual';
}
