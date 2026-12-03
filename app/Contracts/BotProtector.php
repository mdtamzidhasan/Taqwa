<?php

namespace App\Contracts;

use Illuminate\Http\Request;

interface BotProtector
{
    /**
     * The name of the form field(s) this protector needs rendered/validated.
     */
    public function honeypotFieldName(): string;

    /**
     * Determine whether the submitted request passes bot protection.
     */
    public function passes(Request $request): bool;
}
