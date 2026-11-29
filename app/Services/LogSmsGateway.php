<?php

namespace App\Services;

use App\Contracts\SmsGateway;
use Illuminate\Support\Facades\Log;

class LogSmsGateway implements SmsGateway
{
    public function send(string $phone, string $message): bool
    {
        $masked = substr($phone, 0, 2) . 'XXXXXX' . substr($phone, -2);
        Log::info('[Hunar SMS Gateway] Dispatched OTP message', [
            'phone' => $masked,
            'env' => app()->environment(),
        ]);

        return true;
    }
}

