<?php

namespace App\Support;

use App\Exceptions\SchoolRuleException;

class Money
{
    public static function paiseFromRupees(string $amount): int
    {
        $normalized = str_replace([',', ' '], '', trim($amount));

        if (! preg_match('/^\d+(\.\d{1,2})?$/', $normalized)) {
            throw new SchoolRuleException('Enter the amount in rupees, with up to 2 decimal places.');
        }

        [$rupees, $fraction] = array_pad(explode('.', $normalized, 2), 2, '0');
        $paise = ((int) $rupees * 100) + (int) str_pad($fraction, 2, '0');

        if ($paise < 1) {
            throw new SchoolRuleException('The amount must be greater than zero.');
        }

        return $paise;
    }

    public static function format(int $paise): string
    {
        $sign = $paise < 0 ? '-' : '';
        $absolute = abs($paise);
        $rupees = intdiv($absolute, 100);
        $fraction = str_pad((string) ($absolute % 100), 2, '0', STR_PAD_LEFT);

        return $sign.'₹'.self::groupIndian($rupees).'.'.$fraction;
    }

    private static function groupIndian(int $rupees): string
    {
        $digits = (string) $rupees;

        if (strlen($digits) <= 3) {
            return $digits;
        }

        $lastThree = substr($digits, -3);
        $rest = substr($digits, 0, -3);
        $grouped = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);

        return ($grouped ?? $rest).','.$lastThree;
    }
}
