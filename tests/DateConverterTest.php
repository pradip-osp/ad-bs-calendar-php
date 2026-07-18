<?php

declare(strict_types=1);

namespace Pradip\AdBsCalendar\Tests;

use PHPUnit\Framework\TestCase;
use Pradip\AdBsCalendar\DateConverter;
use Pradip\AdBsCalendar\Exceptions\InvalidDateException;

final class DateConverterTest extends TestCase
{
    public function testItConvertsAdToBs(): void
    {
        $this->assertSame('2080-01-01', DateConverter::adToBs('2023-04-14'));
        $this->assertSame('2081-10-18', DateConverter::adToBs('2025-01-31'));
    }

    public function testItConvertsBsToAd(): void
    {
        $this->assertSame('2023-04-14', DateConverter::bsToAd('2080-01-01'));
        $this->assertSame('2025-01-31', DateConverter::bsToAd('2081-10-18'));
    }

    public function testItFormatsConvertedDate(): void
    {
        $this->assertSame('Baisakh 2080 01', DateConverter::adToBs('2023-04-14', 'MMMM YYYY DD'));
        $this->assertSame('बैशाख २०८० ०१', DateConverter::adToBs('2023-04-14', 'MMMM YYYY DD', DateConverter::LANG_NE));
    }

    public function testItRejectsOutOfRangeDates(): void
    {
        $this->expectException(InvalidDateException::class);

        DateConverter::adToBs('2045-01-01');
    }
}
