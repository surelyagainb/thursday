<?php

namespace App\Support;

final class TemporaryPasswordGenerator
{
    public static function generate(string $idNumber, string $birthdate): string
    {
        $date = \Illuminate\Support\Carbon::parse($birthdate)->format('ymd');

        return trim($idNumber).$date;
    }
}
