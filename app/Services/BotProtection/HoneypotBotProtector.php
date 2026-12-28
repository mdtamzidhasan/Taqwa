<?php

namespace App\Services\BotProtection;

use App\Contracts\BotProtector;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;

class HoneypotBotProtector implements BotProtector
{
    protected string $field = 'website';

    protected string $timestampField = 'form_rendered_at';

    protected int $minimumFillSeconds = 3;

    public function honeypotFieldName(): string
    {
        return $this->field;
    }

    /**
     * An encrypted timestamp to embed in the form when it is rendered.
     */
    public function renderedAtToken(): string
    {
        return Crypt::encryptString((string) now()->timestamp);
    }

    public function timestampFieldName(): string
    {
        return $this->timestampField;
    }

    public function passes(Request $request): bool
    {
        if (filled($request->input($this->field))) {
            return false;
        }

        $token = $request->input($this->timestampField);

        if (! is_string($token) || $token === '' || strlen($token) > 2048) {
            return false;
        }

        try {
            $renderedAt = (int) Crypt::decryptString($token);
        } catch (\Throwable) {
            return false;
        }

        $age = now()->timestamp - $renderedAt;

        return $age >= $this->minimumFillSeconds && $age <= 7200;
    }
}
