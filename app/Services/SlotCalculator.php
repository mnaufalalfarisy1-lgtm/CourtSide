<?php

namespace App\Services;

use InvalidArgumentException;

/**
 * [BAGGAS] Logika slot murni (tanpa database) supaya mudah diuji.
 *
 * Slot tersedia = jam operasional dibagi per jam, dikurangi
 * booking aktif dan jadwal yang diblokir pemilik.
 */
final class SlotCalculator
{
    /** Panjang satu slot dalam menit. */
    public const STEP = 60;

    /** "08:00" atau "08:00:00" -> menit sejak 00:00 */
    public static function toMinutes(string $time): int
    {
        $parts = explode(':', $time);

        return ((int) $parts[0]) * 60 + (int) ($parts[1] ?? 0);
    }

    /** menit -> "HH:MM" */
    public static function fromMinutes(int $minutes): string
    {
        return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
    }

    public static function overlaps(int $aStart, int $aEnd, int $bStart, int $bEnd): bool
    {
        return $aStart < $bEnd && $aEnd > $bStart;
    }

    /**
     * Semua slot dalam jam operasional.
     *
     * @return array<int, array{start:string,end:string,start_min:int,end_min:int}>
     */
    public static function generate(string $open, string $close): array
    {
        $openMin = self::toMinutes($open);
        $closeMin = self::toMinutes($close);
        $slots = [];

        for ($start = $openMin; $start + self::STEP <= $closeMin; $start += self::STEP) {
            $slots[] = [
                'start'     => self::fromMinutes($start),
                'end'       => self::fromMinutes($start + self::STEP),
                'start_min' => $start,
                'end_min'   => $start + self::STEP,
            ];
        }

        return $slots;
    }

    /**
     * Slot beserta status ketersediaannya.
     *
     * @param  array<int, array{0:int,1:int,2:string}>  $busy      [mulai_menit, selesai_menit, 'booked'|'blocked']
     * @param  int|null  $earliest  slot yang mulai sebelum menit ini dianggap lewat (null = tidak ada)
     * @return array<int, array{start:string,end:string,start_min:int,end_min:int,status:string,available:bool}>
     */
    public static function build(string $open, string $close, array $busy, ?int $earliest = null): array
    {
        $result = [];

        foreach (self::generate($open, $close) as $slot) {
            $status = 'available';

            if ($earliest !== null && $slot['start_min'] < $earliest) {
                $status = 'past';
            } else {
                foreach ($busy as [$busyStart, $busyEnd, $type]) {
                    if (self::overlaps($slot['start_min'], $slot['end_min'], $busyStart, $busyEnd)) {
                        $status = $type;
                        break;
                    }
                }
            }

            $slot['status'] = $status;
            $slot['available'] = $status === 'available';
            $result[] = $slot;
        }

        return $result;
    }

    /**
     * Ubah daftar jam mulai slot terpilih (["19:00","20:00"]) menjadi rentang [mulai, selesai] dalam menit.
     * Slot harus valid untuk jam operasional dan berurutan tanpa jeda.
     *
     * @param  array<int, string>  $starts
     * @return array{0:int,1:int}
     *
     * @throws InvalidArgumentException
     */
    public static function normalizeSelection(array $starts, string $open, string $close): array
    {
        if ($starts === []) {
            throw new InvalidArgumentException('Pilih minimal satu slot.');
        }

        $valid = [];
        foreach (self::generate($open, $close) as $slot) {
            $valid[$slot['start_min']] = true;
        }

        $minutes = [];
        foreach ($starts as $start) {
            $m = self::toMinutes((string) $start);
            if (! isset($valid[$m])) {
                throw new InvalidArgumentException("Slot {$start} tidak sesuai jam operasional lapangan.");
            }
            $minutes[] = $m;
        }

        $minutes = array_values(array_unique($minutes));
        sort($minutes);

        for ($i = 1, $n = count($minutes); $i < $n; $i++) {
            if ($minutes[$i] !== $minutes[$i - 1] + self::STEP) {
                throw new InvalidArgumentException('Slot yang dipilih harus berurutan tanpa jeda.');
            }
        }

        return [$minutes[0], $minutes[count($minutes) - 1] + self::STEP];
    }
}
