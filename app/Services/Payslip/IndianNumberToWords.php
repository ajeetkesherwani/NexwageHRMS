<?php

namespace App\Services\Payslip;

class IndianNumberToWords
{
    private const ONES = [
        0 => '', 1 => 'One', 2 => 'Two', 3 => 'Three', 4 => 'Four', 5 => 'Five',
        6 => 'Six', 7 => 'Seven', 8 => 'Eight', 9 => 'Nine', 10 => 'Ten',
        11 => 'Eleven', 12 => 'Twelve', 13 => 'Thirteen', 14 => 'Fourteen', 15 => 'Fifteen',
        16 => 'Sixteen', 17 => 'Seventeen', 18 => 'Eighteen', 19 => 'Nineteen',
    ];

    private const TENS = [
        2 => 'Twenty', 3 => 'Thirty', 4 => 'Forty', 5 => 'Fifty',
        6 => 'Sixty', 7 => 'Seventy', 8 => 'Eighty', 9 => 'Ninety',
    ];

    public static function convert(float $amount): string
    {
        $amount = round($amount, 2);
        if ($amount <= 0) {
            return 'Rupees Zero Only';
        }

        $rupees = (int) floor($amount);
        $paise = (int) round(($amount - $rupees) * 100);

        $parts = [];
        $crore = intdiv($rupees, 10000000);
        $rupees %= 10000000;
        if ($crore > 0) {
            $parts[] = self::twoDigitsOrMore($crore) . ' Crore';
        }

        $lakh = intdiv($rupees, 100000);
        $rupees %= 100000;
        if ($lakh > 0) {
            $parts[] = self::twoDigitsOrMore($lakh) . ' Lakh';
        }

        $thousand = intdiv($rupees, 1000);
        $rupees %= 1000;
        if ($thousand > 0) {
            $parts[] = self::twoDigitsOrMore($thousand) . ' Thousand';
        }

        $hundred = intdiv($rupees, 100);
        $rupees %= 100;
        if ($hundred > 0) {
            $parts[] = self::ONES[$hundred] . ' Hundred';
        }

        if ($rupees > 0) {
            $parts[] = self::twoDigitsOrMore($rupees);
        }

        $result = 'Rupees ' . implode(' ', $parts);
        if ($paise > 0) {
            $result .= ' and ' . self::twoDigitsOrMore($paise) . ' Paise';
        }

        return $result . ' Only';
    }

    private static function twoDigitsOrMore(int $num): string
    {
        if ($num < 20) {
            return self::ONES[$num];
        }
        if ($num < 100) {
            return trim(self::TENS[intdiv($num, 10)] . ' ' . self::ONES[$num % 10]);
        }

        $hundred = intdiv($num, 100);
        $rem = $num % 100;
        return trim(self::ONES[$hundred] . ' Hundred ' . ($rem > 0 ? self::twoDigitsOrMore($rem) : ''));
    }
}
