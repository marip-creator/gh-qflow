<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Ticket extends Model
{
    use HasFactory;

    protected $fillable = [
        'ticket_number',
        'user_id',
        'purpose',
        'notes',
        'status',
        'window_id',
        'called_at',
        'amount_due',
        'payment_method',
        'payment_status',
        'payment_reference',
    ];

    protected $casts = [
        'amount_due' => 'decimal:2',
        'called_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function logs()
    {
        return $this->hasMany(TicketLog::class)->orderBy('created_at');
    }

    public function latestLog()
    {
        return $this->hasOne(TicketLog::class)->latestOfMany();
    }

    /** Return the physical station currently responsible for this ticket. */
    public function currentStationId(): ?int
    {
        return match ($this->status) {
            'pending',
            'waiting_records_intake', 'at_records_intake', 'held_records_intake',
            'waiting_release', 'at_release', 'held_release' => 1,

            'waiting_accounting', 'at_accounting', 'held_accounting' => 2,
            'waiting_cashier', 'at_cashier', 'held_cashier' => 3,

            default => null,
        };
    }

    public function isInQueue(): bool
    {
        return str_starts_with($this->status, 'waiting_');
    }

    public function isBeingServed(): bool
    {
        return str_starts_with($this->status, 'at_');
    }

    public function isFinished(): bool
    {
        return in_array($this->status, ['completed', 'cancelled'], true);
    }

    /** Display the short public-facing ticket number, e.g. A-007. */
    public function getDisplayNumberAttribute(): string
    {
        $parts = explode('-', (string) $this->ticket_number);
        return 'A-' . (string) end($parts);
    }

    public function getPaymentLabelAttribute(): string
    {
        if ($this->payment_status === 'unpaid') {
            return 'Unpaid';
        }

        return match ($this->payment_method) {
            'cash' => 'Paid (Cash)',
            'online' => 'Paid (Online)',
            'waived' => 'Waived / No Fee',
            default => 'Paid',
        };
    }

    public function getPaymentBadgeColorAttribute(): string
    {
        return $this->payment_status === 'paid'
            ? 'bg-emerald-100 text-emerald-800'
            : 'bg-amber-100 text-amber-800';
    }
}