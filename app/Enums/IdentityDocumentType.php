<?php

namespace App\Enums;

enum IdentityDocumentType: string
{
    case Nid = 'nid';
    case BirthCertificate = 'birth_certificate';
    case Passport = 'passport';
    case Other = 'other';
}
