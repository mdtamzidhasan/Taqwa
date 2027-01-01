<?php

namespace App\Enums;

/** How a member handed over money that an administrator records by hand. */
enum ManualPaymentMethod: string
{
    case Cash = 'cash';
    case BankTransfer = 'bank_transfer';
    case Bkash = 'bkash';
    case Nagad = 'nagad';
    case Rocket = 'rocket';
    case Cheque = 'cheque';
    case Other = 'other';

    public function label(): string
    {
        return __('admin.manual_payment.methods.'.$this->value);
    }
}
