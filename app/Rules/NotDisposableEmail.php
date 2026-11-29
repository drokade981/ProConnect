<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class NotDisposableEmail implements ValidationRule
{
    private const DISPOSABLE_DOMAINS = [
        'mailinator.com',
        'tempmail.com',
        'temp-mail.org',
        'guerrillamail.com',
        '10minutemail.com',
        'yopmail.com',
        'throwawaymail.com',
        'trashmail.com',
        'getnada.com',
        'sharklasers.com',
        'maildrop.cc',
        'dispostable.com',
    ];

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (empty($value)) {
            return;
        }

        $parts = explode('@', strtolower(trim((string) $value)));
        $domain = $parts[1] ?? '';

        if (in_array($domain, self::DISPOSABLE_DOMAINS, true)) {
            $fail('Disposable email addresses are not allowed.');
        }
    }
}

