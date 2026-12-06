<?php

namespace App\Support;

use Carbon\Carbon;
use Carbon\CarbonInterface;

/** [BAGGAS] Pemformat tampilan (Rupiah, tanggal, jam) tanpa bergantung locale server. */
final class Format
{
    private const DAYS = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];

    private const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    public static function rupiah(float|int|string|null $amount): string
    {
        return 'Rp ' . number_format((float) $amount, 0, ',', '.');
    }

    /** Contoh: "Sen, 23 Nov 2026" */
    public static function date(CarbonInterface|string|null $date): string
    {
        if ($date === null || $date === '') {
            return '-';
        }

        $c = $date instanceof CarbonInterface ? $date : Carbon::parse($date);

        return self::DAYS[$c->dayOfWeek] . ', ' . $c->day . ' ' . self::MONTHS[$c->month - 1] . ' ' . $c->year;
    }

    /** Contoh: "23 Nov 2026, 19:30" */
    public static function dateTime(CarbonInterface|string|null $date): string
    {
        if ($date === null || $date === '') {
            return '-';
        }

        $c = $date instanceof CarbonInterface ? $date : Carbon::parse($date);

        return $c->day . ' ' . self::MONTHS[$c->month - 1] . ' ' . $c->year . ', ' . $c->format('H:i');
    }

    /** "19:00:00" -> "19:00" */
    public static function time(?string $time): string
    {
        return $time === null ? '-' : substr($time, 0, 5);
    }
}
