<?php

namespace App\Support;

class OfficeDirectory
{
    private const SCHEDULE = [
        'weekdays' => 'Monday to Friday: 8:00 AM to 5:00 PM',
        'saturday' => 'Saturday: 8:00 AM to 12:00 PM',
        'sunday' => 'Sunday: Closed',
    ];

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