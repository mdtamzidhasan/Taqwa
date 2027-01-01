<?php

namespace App\Enums;

enum DonationSource: string
{
    case Public = 'public';
    case Member = 'member';
    case Admin = 'admin';
}
