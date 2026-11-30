<?php

namespace App\Support;

class TicketPurpose
{
    /**
     * Purposes currently available to requesters when filing a ticket.
     * This list is shared by the form dropdown and server-side validation.
     */
    public const ALL = [
        'TOR',
        'Grade Slip',
        'Study Load',
        'Clearance',
        'Certification',
        'Others',
    ];

    public static function validationRule(): string
    {
        return 'in:' . implode(',', self::ALL);
    }
}