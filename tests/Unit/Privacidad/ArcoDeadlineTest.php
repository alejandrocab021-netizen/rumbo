<?php

namespace Tests\Unit\Privacidad;

use App\Privacy\ArcoDeadline;
use PHPUnit\Framework\TestCase;

class ArcoDeadlineTest extends TestCase
{
    public function test_adds_twenty_business_days_from_a_monday(): void
    {
        // Lunes 1 de diciembre de 2026 → 4 semanas hábiles después: lunes 29.
        $this->assertSame('2026-12-29', ArcoDeadline::for('2026-12-01')->toDateString());
    }

    public function test_skips_weekends_from_a_friday(): void
    {
        // Viernes 4 dic → el día 1 hábil es lunes 7; el 20 es viernes 1 ene 2027.
        $this->assertSame('2027-01-01', ArcoDeadline::for('2026-12-04')->toDateString());
    }

    public function test_reception_on_a_weekend_counts_from_next_monday(): void
    {
        // Sábado 5 y domingo 6 de diciembre → mismo plazo que si llegara el viernes 4.
        $this->assertSame('2027-01-01', ArcoDeadline::for('2026-12-05')->toDateString());
        $this->assertSame('2027-01-01', ArcoDeadline::for('2026-12-06')->toDateString());
    }

    public function test_deadline_is_never_on_a_weekend(): void
    {
        foreach (range(0, 13) as $offset) {
            $due = ArcoDeadline::for((new \DateTimeImmutable('2026-11-30'))->modify("+{$offset} days"));
            $this->assertFalse($due->isWeekend());
        }
    }

    public function test_custom_number_of_business_days(): void
    {
        $this->assertSame('2026-12-02', ArcoDeadline::for('2026-12-01', 1)->toDateString());
        $this->assertSame('2026-12-07', ArcoDeadline::for('2026-12-04', 1)->toDateString());
    }
}
