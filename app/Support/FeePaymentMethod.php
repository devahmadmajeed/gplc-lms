<?php

namespace App\Support;

final class FeePaymentMethod
{
    public static function label(?string $method): string
    {
        return match (strtolower(trim((string) $method))) {
            'cash' => 'Cash',
            'bank transfer' => 'Bank',
            default => filled($method) ? ucwords((string) $method) : '—',
        };
    }
}
