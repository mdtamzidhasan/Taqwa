<?php

namespace App\Exceptions;

use RuntimeException;

class MembershipApplicationAlreadyProcessed extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('This membership application has already been reviewed.');
    }
}
