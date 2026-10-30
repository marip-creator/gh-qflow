<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TicketLog extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'ticket_id',
        'station_id',
        'staff_id',
        'action',
        'notes',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    public function ticket()
    {
        return $this->belongsTo(Ticket::class);
    }

    public function station()
    {
        return $this->belongsTo(Station::class);
    }

    public function staff()
    {
        return $this->belongsTo(User::class, 'staff_id');
    }
}