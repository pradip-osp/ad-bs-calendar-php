<?php

declare(strict_types=1);

namespace Pradip\AdBsCalendar;

use DateTimeImmutable;
use DateTimeZone;
use Pradip\AdBsCalendar\Exceptions\InvalidDateException;
use RuntimeException;

final class DateConverter
{
    public const AD = 'AD';
    public const BS = 'BS';
    public const LANG_EN = 'en-US';
    public const LANG_NE = 'ne-NP';

    private const BS_DATA_SHA256 = '079673a7dbc7cb68820911ceefbe86e9422ba52948c227a8fc5f4cc8ecadbfb3';

    private const BS_MONTHS = [
        'Baisakh',
        'Jestha',
        'Ashadh',
        'Shrawan',
        'Bhadra',
        'Ashwin',
        'Kartik',
        'Mangsir',
        'Poush',
        'Magh',
        'Falgun',
        'Chaitra',
    ];

    private const BS_MONTHS_NE = [
        'बैशाख',
        'जेठ',
        'असार',
        'श्रावण',
        'भदौ',
        'आश्विन',
        'कार्तिक',
        'मंसिर',
        'पौष',
        'माघ',
        'फाल्गुन',
        'चैत्र',
    ];

    private const AD_MONTHS = [
        'January',
        'February',
        'March',
        'April',
        'May',
        'June',
        'July',
        'August',
        'September',
        'October',
        'November',
        'December',
    ];

    private const AD_MONTHS_NE = [
        'जनवरी',
        'फेब्रुअरी',
        'मार्च',
        'अप्रिल',
        'मे',
        'जुन',
        'जुलाई',
        'अगस्ट',
        'सेप्टेम्बर',
        'अक्टोबर',
        'नोभेम्बर',
        'डिसेम्बर',
    ];

    private static ?array $bsData = null;

    public static function adToBs(string $date, ?string $format = null, string $lang = self::LANG_EN): string
    {
        return self::convert($date, self::BS, $format, $lang);
    }

    public static function bsToAd(string $date, ?string $format = null, string $lang = self::LANG_EN): string
    {
        return self::convert($date, self::AD, $format, $lang);
    }

    public static function convert(
        string $date,
        string $toType,
        ?string $format = null,
        string $lang = self::LANG_EN
    ): string {
        self::assertCalendarType($toType);
        self::assertLanguage($lang);

        $result = $toType === self::BS
            ? self::convertAdToBs($date)
            : self::convertBsToAd($date);

        return $format === null ? $result : self::format($result, $toType, $format, $lang);
    }

    public static function getStartAndEndDate(string $type, ?string $date = null): array
    {
        self::assertCalendarType($type);

        if ($type === self::AD) {
            $adDate = self::parseDate($date ?? self::today());

            return [
                'startOfMonth' => $adDate->modify('first day of this month')->format('Y-m-d'),
                'endOfMonth' => $adDate->modify('last day of this month')->format('Y-m-d'),
            ];
        }

        $bsDate = self::adToBs($date ?? self::today());
        [$year, $month] = explode('-', $bsDate);
        $monthData = self::data()[$year][$month] ?? null;

        if ($monthData === null) {
            throw new InvalidDateException('Invalid BS date or date out of supported range.');
        }

        return [
            'startOfMonth' => $monthData['startDate'],
            'endOfMonth' => $monthData['endDate'],
        ];
    }

    public static function format(
        string $date,
        string $type,
        string $format,
        string $lang = self::LANG_EN
    ): string {
        self::assertCalendarType($type);
        self::assertLanguage($lang);

        [$year, $month, $day] = self::normalizeParts($date);
        $monthIndex = (int) $month - 1;

        $monthPlaceholder = '__AD_BS_CALENDAR_MONTH__';
        $formatted = str_replace('MMMM', $monthPlaceholder, $format);
        $formatted = str_replace(
            ['YYYY', 'MM', 'DD'],
            [$year, $month, $day],
            $formatted
        );

        if (str_contains($format, 'MMMM')) {
            $monthName = self::monthName($type, $monthIndex, $lang);
            $formatted = str_replace($monthPlaceholder, $monthName, $formatted);
        }

        return $lang === self::LANG_NE ? self::convertToNepaliNumerals($formatted) : $formatted;
    }

    public static function convertToNepaliNumerals(string $value): string
    {
        return strtr($value, [
            '0' => '०',
            '1' => '१',
            '2' => '२',
            '3' => '३',
            '4' => '४',
            '5' => '५',
            '6' => '६',
            '7' => '७',
            '8' => '८',
            '9' => '९',
        ]);
    }

    public static function bsMonths(string $lang = self::LANG_EN): array
    {
        self::assertLanguage($lang);

        return $lang === self::LANG_NE ? self::BS_MONTHS_NE : self::BS_MONTHS;
    }

    public static function adMonths(string $lang = self::LANG_EN): array
    {
        self::assertLanguage($lang);

        return $lang === self::LANG_NE ? self::AD_MONTHS_NE : self::AD_MONTHS;
    }

    private static function convertAdToBs(string $date): string
    {
        $currentDate = self::parseDate($date);

        foreach (self::data() as $year => $months) {
            foreach ($months as $month => $dates) {
                $startDate = self::parseDate($dates['startDate']);
                $endDate = self::parseDate($dates['endDate']);

                if ($currentDate < $startDate || $currentDate > $endDate) {
                    continue;
                }

                $day = $startDate->diff($currentDate)->days + 1;

                return sprintf('%04d-%02d-%02d', (int) $year, (int) $month, $day);
            }
        }

        throw new InvalidDateException('Invalid AD date or date out of supported range.');
    }

    private static function convertBsToAd(string $date): string
    {
        [$year, $month, $day] = self::normalizeParts($date);
        $monthData = self::data()[$year][$month] ?? null;

        if ($monthData === null) {
            throw new InvalidDateException('Invalid BS date or date out of supported range.');
        }

        $startDate = self::parseDate($monthData['startDate']);
        $endDate = self::parseDate($monthData['endDate']);
        $adDate = $startDate->modify(sprintf('+%d days', (int) $day - 1));

        if ($adDate > $endDate) {
            throw new InvalidDateException('Invalid BS date or date out of supported range.');
        }

        return $adDate->format('Y-m-d');
    }

    private static function normalizeParts(string $date): array
    {
        if (! preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $date, $matches)) {
            throw new InvalidDateException('Date must be in YYYY-MM-DD format.');
        }

        $year = (int) $matches[1];
        $month = (int) $matches[2];
        $day = (int) $matches[3];

        if ($month < 1 || $month > 12 || $day < 1 || $day > 32) {
            throw new InvalidDateException('Date must be in YYYY-MM-DD format.');
        }

        return [
            sprintf('%04d', $year),
            sprintf('%02d', $month),
            sprintf('%02d', $day),
        ];
    }

    private static function parseDate(string $date): DateTimeImmutable
    {
        [$year, $month, $day] = self::normalizeParts($date);
        $parsed = DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            "{$year}-{$month}-{$day}",
            new DateTimeZone('UTC')
        );

        if (! $parsed || $parsed->format('Y-m-d') !== "{$year}-{$month}-{$day}") {
            throw new InvalidDateException('Date must be a valid calendar date.');
        }

        return $parsed;
    }

    private static function today(): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d');
    }

    private static function monthName(string $type, int $monthIndex, string $lang): string
    {
        $months = match ($type) {
            self::BS => $lang === self::LANG_NE ? self::BS_MONTHS_NE : self::BS_MONTHS,
            self::AD => $lang === self::LANG_NE ? self::AD_MONTHS_NE : self::AD_MONTHS,
        };

        return $months[$monthIndex] ?? throw new InvalidDateException('Invalid month.');
    }

    private static function assertCalendarType(string $type): void
    {
        if (! in_array($type, [self::AD, self::BS], true)) {
            throw new InvalidDateException('Calendar type must be AD or BS.');
        }
    }

    private static function assertLanguage(string $lang): void
    {
        if (! in_array($lang, [self::LANG_EN, self::LANG_NE], true)) {
            throw new InvalidDateException('Language must be en-US or ne-NP.');
        }
    }

    private static function data(): array
    {
        if (self::$bsData !== null) {
            return self::$bsData;
        }

        $path = dirname(__DIR__) . '/data/bs.json';
        $json = file_get_contents($path);

        if ($json === false) {
            throw new RuntimeException('Unable to read BS calendar data.');
        }

        if (hash('sha256', $json) !== self::BS_DATA_SHA256) {
            throw new RuntimeException('BS calendar data integrity check failed.');
        }

        $data = json_decode($json, true);

        if (! is_array($data)) {
            throw new RuntimeException('Invalid BS calendar data.');
        }

        return self::$bsData = $data;
    }
}
