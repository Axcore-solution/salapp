<?php

namespace App\Models;

use Axcore\CoreSaas\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Service extends Model
{
    use BelongsToOrganization;

    protected $fillable = ['organization_id', 'category_id', 'name', 'description', 'duration_minutes', 'price_cents', 'active', 'sort'];

    protected $casts = ['active' => 'boolean', 'duration_minutes' => 'integer', 'price_cents' => 'integer'];

    public function category(): BelongsTo
    {
        return $this->belongsTo(ServiceCategory::class, 'category_id');
    }

    public function staff(): BelongsToMany
    {
        return $this->belongsToMany(Staff::class, 'service_staff')->withPivot('price_cents');
    }

    public function price(): float
    {
        return $this->price_cents / 100;
    }

    /** "45 min" / "1 h 15 min" (translated). */
    public static function durationLabel(int $minutes): string
    {
        $h = intdiv($minutes, 60);
        $m = $minutes % 60;

        return match (true) {
            $h === 0 => __(':n min', ['n' => $m]),
            $m === 0 => __(':n h', ['n' => $h]),
            default => __(':h h :m min', ['h' => $h, 'm' => $m]),
        };
    }
}
