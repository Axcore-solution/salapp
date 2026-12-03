<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AppointmentService extends Model
{
    public $timestamps = false;

    protected $fillable = ['appointment_id', 'service_id', 'name', 'duration_minutes', 'price_cents', 'sort'];

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }
}
