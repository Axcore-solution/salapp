<?php

namespace App\Models;

use App\Support\SalonTime;
use Axcore\CoreSaas\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Staff extends Model
{
    use BelongsToOrganization;

    protected $table = 'staff';

    public const DAYS = ['mon' => 'Monday', 'tue' => 'Tuesday', 'wed' => 'Wednesday', 'thu' => 'Thursday', 'fri' => 'Friday', 'sat' => 'Saturday', 'sun' => 'Sunday'];

    protected $fillable = ['organization_id', 'user_id', 'name', 'title', 'bio', 'photo_path', 'color', 'working_hours', 'active', 'sort'];

    protected $casts = ['working_hours' => 'array', 'active' => 'boolean'];

    /** Translated weekday names keyed mon..sun. */
    public static function dayLabels(): array
    {
        return [
            'mon' => __('Monday'), 'tue' => __('Tuesday'), 'wed' => __('Wednesday'), 'thu' => __('Thursday'),
            'fri' => __('Friday'), 'sat' => __('Saturday'), 'sun' => __('Sunday'),
        ];
    }

    public static function defaultHours(): array
    {
        $day = [['09:00', '18:00']];

        return ['mon' => $day, 'tue' => $day, 'wed' => $day, 'thu' => $day, 'fri' => $day, 'sat' => [['09:00', '15:00']], 'sun' => []];
    }

    protected static function booted(): void
    {
        static::creating(function (Staff $s) {
            $s->calendar_token = $s->calendar_token ?: Str::random(32);
            $s->working_hours ??= self::defaultHours();
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class, 'service_staff')->withPivot('price_cents');
    }

    public function timeOff(): HasMany
    {
        return $this->hasMany(StaffTimeOff::class)->orderBy('starts_on');
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function photoUrl(): ?string
    {
        return $this->photo_path && Storage::disk('public')->exists($this->photo_path) ? Storage::disk('public')->url($this->photo_path) : null;
    }

    /** Working windows for a local date as [['09:00','13:00'], ...]. */
    public function windowsFor(string $date): array
    {
        $key = SalonTime::dayKey(Carbon::parse($date)->dayOfWeekIso);
        $w = array_values(array_filter($this->working_hours[$key] ?? [], fn ($x) => ! empty($x[0]) && ! empty($x[1]) && $x[0] < $x[1]));
        usort($w, fn ($a, $b) => strcmp($a[0], $b[0]));

        return $w;
    }

    public function onLeave(string $date): bool
    {
        $rows = $this->relationLoaded('timeOff') ? $this->timeOff : $this->timeOff()->get();

        return $rows->contains(fn ($t) => $t->starts_on->toDateString() <= $date && $t->ends_on->toDateString() >= $date);
    }

    /** Price this person charges for a service (own override, else the menu price). */
    public function priceFor(Service $service): int
    {
        $pivot = $this->services->firstWhere('id', $service->id)?->pivot?->price_cents;

        return $pivot !== null ? (int) $pivot : (int) $service->price_cents;
    }
}
