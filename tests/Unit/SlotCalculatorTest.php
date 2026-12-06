<?php

namespace Tests\Unit;

use App\Services\SlotCalculator;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class SlotCalculatorTest extends TestCase
{
    public function test_generate_slots_per_hour_within_operating_hours(): void
    {
        $slots = SlotCalculator::generate('08:00:00', '11:00:00');

        $this->assertCount(3, $slots);
        $this->assertSame('08:00', $slots[0]['start']);
        $this->assertSame('11:00', $slots[2]['end']);
    }

    public function test_build_marks_booked_blocked_and_past_slots(): void
    {
        $busy = [
            [9 * 60, 10 * 60, 'booked'],
            [10 * 60, 11 * 60, 'blocked'],
        ];

        $slots = SlotCalculator::build('08:00', '12:00', $busy, 8 * 60 + 30);

        $this->assertSame('past', $slots[0]['status']);       // 08:00 < 08:30
        $this->assertSame('booked', $slots[1]['status']);
        $this->assertSame('blocked', $slots[2]['status']);
        $this->assertSame('available', $slots[3]['status']);
        $this->assertTrue($slots[3]['available']);
    }

    public function test_overlaps(): void
    {
        $this->assertTrue(SlotCalculator::overlaps(60, 120, 90, 150));
        $this->assertFalse(SlotCalculator::overlaps(60, 120, 120, 180)); // bersebelahan, tidak bentrok
    }

    public function test_normalize_selection_returns_range(): void
    {
        $this->assertSame([19 * 60, 21 * 60], SlotCalculator::normalizeSelection(['20:00', '19:00'], '08:00', '23:00'));
    }

    public function test_normalize_selection_rejects_gap_empty_and_out_of_hours(): void
    {
        foreach ([[[], 'minimal'], [['09:00', '11:00'], 'berurutan'], [['07:00'], 'jam operasional']] as [$input, $needle]) {
            try {
                SlotCalculator::normalizeSelection($input, '08:00', '23:00');
                $this->fail('Seharusnya melempar exception');
            } catch (InvalidArgumentException $e) {
                $this->assertStringContainsString($needle, $e->getMessage());
            }
        }
    }
}
