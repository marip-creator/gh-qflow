<?php

namespace App\Support;

class TicketPurpose
{
    /**
     * Every purpose a beneficiary can select when filing a ticket.
     * Single source of truth for validation AND the form dropdown.
     */
    public const ALL = [
        'TOR',
        'Grade Slip',
        'Study Load',
        'Prospectus',
        'Clearance',
        'Certification',
        'Payment Only',
        'Inquiry Only',
        'Others',
    ];

    public static function validationRule(): string
    {
        return 'in:' . implode(',', self::ALL);
    }
}