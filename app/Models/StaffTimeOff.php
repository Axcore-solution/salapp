<?php

namespace App\Models;

use Axcore\CoreSaas\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StaffTimeOff extends Model
{
    use BelongsToOrganization;

    protected $table = 'staff_time_off';

    protected $fillable = ['organization_id', 'staff_id', 'starts_on', 'ends_on', 'note'];

    protected $casts = ['starts_on' => 'date', 'ends_on' => 'date'];

    public function staff(): BelongsTo
    {
        return $this->belongsTo(Staff::class);
    }
}
