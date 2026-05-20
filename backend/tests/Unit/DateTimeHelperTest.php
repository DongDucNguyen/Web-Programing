<?php

namespace Tests\Unit;

use App\Support\DateTimeHelper;
use Tests\TestCase;

class DateTimeHelperTest extends TestCase
{
    public function test_it_normalizes_values_to_the_application_timezone(): void
    {
        config()->set('app.timezone', 'Asia/Ho_Chi_Minh');

        $normalized = DateTimeHelper::parse('2026-05-19 08:00:00', 'UTC');

        $this->assertNotNull($normalized);
        $this->assertSame('Asia/Ho_Chi_Minh', $normalized->getTimezone()->getName());
        $this->assertSame('2026-05-19 15:00:00', $normalized->format('Y-m-d H:i:s'));
    }

    public function test_it_outputs_iso_strings_in_the_requested_timezone(): void
    {
        config()->set('app.timezone', 'Asia/Ho_Chi_Minh');

        $isoString = DateTimeHelper::toIsoString(
            '2026-05-19 15:00:00',
            'Asia/Ho_Chi_Minh',
            'UTC',
        );

        $this->assertSame('2026-05-19T08:00:00+00:00', $isoString);
    }
}
