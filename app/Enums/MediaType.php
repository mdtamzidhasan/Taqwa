<?php

namespace App\Enums;

enum MediaType: string
{
    case Image = 'image';
    case Document = 'document';
    case Video = 'video';
    case Other = 'other';
}
