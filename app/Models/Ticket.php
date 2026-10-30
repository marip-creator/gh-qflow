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
        'status',
        'amount_due',
        'payment_method',
        'payment_status',
        'payment_reference',
    ];

    protected $casts = [
        'amount_due' => 'decimal:2',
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

    /**
     * Station ID this ticket is currently tied to, based on its status.
     * Records = 1, Accounting = 2, Cashier = 3 (matches the seeder order).
     */
    public function currentStationId(): ?int
    {
        return match ($this->status) {
            'waiting_records', 'at_records',
            'waiting_release', 'at_release' => 1,
            'waiting_accounting', 'at_accounting' => 2,
            'waiting_cashier', 'at_cashier' => 3,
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
        return in_array($this->status, ['completed', 'cancelled']);
    }
}