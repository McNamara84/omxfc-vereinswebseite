<?php

namespace App\Support;

class PayPalMe
{
    /**
     * Link auf das PayPal.me-Konto des Vereins mit vorausgefülltem Betrag.
     */
    public static function url(int $amountCents): string
    {
        $username = config('services.paypal.me_username', 'OfficialMaddraxFanclub');

        return "https://paypal.me/{$username}/".Euro::decimal($amountCents).'EUR?locale.x=de_DE';
    }
}
