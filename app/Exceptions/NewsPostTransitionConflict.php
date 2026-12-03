<?php

namespace App\Exceptions;

use RuntimeException;

class NewsPostTransitionConflict extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('This story is no longer in the expected state — someone else may have just reviewed it. Please refresh and try again.');
    }
}
