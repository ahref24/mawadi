<?php

namespace App\Support;

/**
 * Converts amounts to words for the printed collection receipts, following
 * the legacy `convert_number_to_words` helper in printcashier.php.
 */
class NumberToWords
{
    /**
     * @var array<int|string, string>
     */
    private const DICTIONARY = [
        0 => 'Zero',
        1 => 'One',
        2 => 'Two',
        3 => 'Three',
        4 => 'Four',
        5 => 'Five',
        6 => 'Six',
        7 => 'Seven',
        8 => 'Eight',
        9 => 'Nine',
        10 => 'Ten',
        11 => 'Eleven',
        12 => 'Twelve',
        13 => 'Thirteen',
        14 => 'Fourteen',
        15 => 'Fifteen',
        16 => 'Sixteen',
        17 => 'Seventeen',
        18 => 'Eighteen',
        19 => 'Nineteen',
        20 => 'Twenty',
        30 => 'Thirty',
        40 => 'Forty',
        50 => 'Fifty',
        60 => 'Sixty',
        70 => 'Seventy',
        80 => 'Eighty',
        90 => 'Ninety',
        100 => 'Hundred',
        1000 => 'Thousand',
        1000000 => 'Million',
        1000000000 => 'Billion',
        1000000000000 => 'Trillion',
        1000000000000000 => 'Quadrillion',
        1000000000000000000 => 'Quintillion',
    ];

    public static function convert(float $number): string
    {
        $number = round($number, 2);

        if ($number < 0) {
            return 'negative '.self::convert(abs($number));
        }

        [$whole, $fraction] = explode('.', number_format($number, 2, '.', ''));

        $string = self::convertWhole((int) $whole);

        if ((int) $fraction > 0) {
            $words = [];

            foreach (str_split(str_pad($fraction, 2, '0')) as $digit) {
                $words[] = self::DICTIONARY[(int) $digit];
            }

            $string .= ' Pesos and '.implode(' ', $words);
        }

        return $string;
    }

    private static function convertWhole(int $number): string
    {
        if (isset(self::DICTIONARY[$number])) {
            return self::DICTIONARY[$number];
        }

        if ($number < 100) {
            $tens = ((int) ($number / 10)) * 10;

            return self::DICTIONARY[$tens].'-'.self::DICTIONARY[$number % 10];
        }

        if ($number < 1000) {
            $hundreds = ((int) ($number / 100));

            return self::DICTIONARY[$hundreds].' '.self::DICTIONARY[100]
                .($number % 100 !== 0 ? ' '.self::convertWhole($number % 100) : '');
        }

        $baseUnit = (int) pow(1000, floor(log($number, 1000)));
        $numBaseUnits = (int) ($number / $baseUnit);
        $remainder = $number % $baseUnit;

        $string = self::DICTIONARY[$numBaseUnits].' '.self::DICTIONARY[$baseUnit];

        if ($remainder === 0) {
            return $string;
        }

        return $string.($remainder < 100 ? ' ' : ', ').self::convertWhole($remainder);
    }
}
