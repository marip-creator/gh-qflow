<?php

namespace App\Support;

use Carbon\CarbonInterface;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;

class OfficeDirectory
{
    private const SCHEDULE = [
        'weekdays' => 'Monday to Friday: 8:00 AM to 5:00 PM',
        'saturday' => 'Saturday: 8:00 AM to 12:00 PM',
        'sunday' => 'Sunday: Closed',
    ];

    private const WEEKDAY_OPEN = '08:00';
    private const WEEKDAY_CLOSE = '17:00';
    private const SATURDAY_OPEN = '08:00';
    private const SATURDAY_CLOSE = '12:00';

    private const OFFICES = [
        'records' => [
            'name' => 'Records / Registrar',
            'phones' => [
                '0995-794-4199',
                '0995-412-7418',
            ],
        ],
        'cashier' => [
            'name' => 'Cashier',
            'phones' => [
                '0961-884-1264',
            ],
        ],
        'accounting' => [
            'name' => "Student's Accounting",
            'phones' => [
                '0955-199-3021',
            ],
        ],
    ];

    /**
     * Check the published weekly schedule using the application's timezone.
     * Holiday closures and special announcements are not represented here.
     */
    public static function isOpenAt(?CarbonInterface $dateTime = null): bool
    {
        $dateTime ??= now();
        $time = $dateTime->format('H:i');

        if ($dateTime->dayOfWeekIso >= 1 && $dateTime->dayOfWeekIso <= 5) {
            return $time >= self::WEEKDAY_OPEN && $time < self::WEEKDAY_CLOSE;
        }

        if ($dateTime->dayOfWeekIso === 6) {
            return $time >= self::SATURDAY_OPEN && $time < self::SATURDAY_CLOSE;
        }

        return false;
    }

    /**
     * Count only the seconds that fall inside the published weekly operating
     * schedule between two timestamps. Evenings, overnight periods, Sundays,
     * and time outside the Saturday window are excluded.
     *
     * This does not account for public holidays or one-off office closures;
     * those require an explicit holiday/special-hours calendar.
     */
    public static function operatingSecondsBetween(
        DateTimeInterface $start,
        DateTimeInterface $end
    ): int {
        $timezone = new DateTimeZone(config('app.timezone', 'Asia/Manila'));
        $startAt = DateTimeImmutable::createFromInterface($start)->setTimezone($timezone);
        $endAt = DateTimeImmutable::createFromInterface($end)->setTimezone($timezone);

        if ($endAt <= $startAt) {
            return 0;
        }

        $totalSeconds = 0;
        $day = $startAt->setTime(0, 0, 0);

        while ($day <= $endAt) {
            $dayOfWeek = (int) $day->format('N');
            $window = match (true) {
                $dayOfWeek >= 1 && $dayOfWeek <= 5 => [self::WEEKDAY_OPEN, self::WEEKDAY_CLOSE],
                $dayOfWeek === 6 => [self::SATURDAY_OPEN, self::SATURDAY_CLOSE],
                default => null,
            };

            if ($window !== null) {
                [$openingTime, $closingTime] = $window;
                [$openingHour, $openingMinute] = array_map('intval', explode(':', $openingTime));
                [$closingHour, $closingMinute] = array_map('intval', explode(':', $closingTime));

                $opensAt = $day->setTime($openingHour, $openingMinute, 0);
                $closesAt = $day->setTime($closingHour, $closingMinute, 0);

                $overlapStart = max($startAt->getTimestamp(), $opensAt->getTimestamp());
                $overlapEnd = min($endAt->getTimestamp(), $closesAt->getTimestamp());

                if ($overlapEnd > $overlapStart) {
                    $totalSeconds += $overlapEnd - $overlapStart;
                }
            }

            $day = $day->modify('+1 day');
        }

        return $totalSeconds;
    }

    public static function hours(?string $office = null): string
    {
        $name = $office !== null && isset(self::OFFICES[$office])
            ? self::OFFICES[$office]['name']
            : 'Records, Cashier, and Accounting';

        return $name . " working hours:\n"
            . implode("\n", self::SCHEDULE)
            . "\n\nSchedules may change during holidays or special announcements.";
    }

    public static function contact(string $office): string
    {
        if (! isset(self::OFFICES[$office])) {
            return 'Please select Records, Cashier, or Accounting.';
        }

        $details = self::OFFICES[$office];

        return $details['name'] . " contact information:\n"
            . implode(' / ', $details['phones'])
            . "\n\n" . self::hours($office);
    }

    public static function menu(): array
    {
        return [
            ['label' => 'Records', 'message' => 'Contact Records'],
            ['label' => 'Cashier', 'message' => 'Contact Cashier'],
            ['label' => 'Accounting', 'message' => 'Contact Accounting'],
        ];
    }

    public static function hoursMenu(): array
    {
        return [
            ['label' => 'Records', 'message' => 'Records working hours'],
            ['label' => 'Cashier', 'message' => 'Cashier working hours'],
            ['label' => 'Accounting', 'message' => 'Accounting working hours'],
        ];
    }
}