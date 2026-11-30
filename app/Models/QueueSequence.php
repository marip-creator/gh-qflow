<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QueueSequence extends Model
{
    protected $table = 'queue_sequence';

    protected $fillable = [
        'station_id',
        'date',
        'last_number',
    ];

    protected $casts = [
        'date' => 'date',
    ];

    public function station()
    {
        return $this->belongsTo(Station::class);
    }
}