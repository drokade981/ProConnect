<?php

namespace App\Contracts;

interface SmsGateway
{
    /**
     * Send an SMS message to a normalized 10-digit Indian phone number.
     */
    public function send(string $phone, string $message): bool;
}

