<?php

namespace App\Enums;

enum DonationCategoryType: string
{
    case General = 'general';
    case Zakat = 'zakat';
    case Sadaqah = 'sadaqah';
    case Qurbani = 'qurbani';
    case Program = 'program';
    case Emergency = 'emergency';
    case Other = 'other';
}
