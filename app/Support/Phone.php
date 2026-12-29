<?php

namespace App\Support;

/** Numéros algériens : « 0555 12 34 56 », « +213 555… », « 00213… » → « 213555123456 ». */
class Phone
{
    public static function normalize(?string $number): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $number);
        if ($digits === '') {
            return null;
        }
        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }
        if (str_starts_with($digits, '0') && strlen($digits) === 10) {
            $digits = '213'.substr($digits, 1);
        }

        return $digits;
    }

    /** Numéro mobile algérien valide (05, 06, 07) ou numéro international plausible. */
    public static function valid(?string $number): bool
    {
        $n = self::normalize($number);

        return $n !== null && (preg_match('/^213[567]\d{8}$/', $n) === 1 || (! str_starts_with($n, '213') && strlen($n) >= 9 && strlen($n) <= 15));
    }

    /** Affichage local : 213555123456 → 0555 12 34 56. */
    public static function display(?string $number): string
    {
        $n = self::normalize($number);
        if ($n && preg_match('/^213(\d{3})(\d{2})(\d{2})(\d{2})$/', $n, $m)) {
            return "0$m[1] $m[2] $m[3] $m[4]";
        }

        return (string) $number;
    }

    public static function whatsappLink(string $number, string $text = ''): string
    {
        return 'https://wa.me/'.self::normalize($number).($text !== '' ? '?text='.rawurlencode(Bidi::auto($text)) : '');
    }
}
