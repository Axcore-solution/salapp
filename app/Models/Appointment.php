<?php

namespace App\Models;

use App\Support\SalonTime;
use Axcore\CoreSaas\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class Appointment extends Model
{
    use BelongsToOrganization;

    /** Statuses that occupy the calendar (a pending_payment hold only counts until it expires). */
    public const BLOCKING = ['pending_payment', 'confirmed', 'checked_in', 'completed'];
    /** Statuses that can still be changed, cancelled or paid. */
    public const ACTIVE = ['pending_payment', 'confirmed', 'checked_in'];
    public const HOLD_MINUTES = 15;

    protected $fillable = [
        'organization_id', 'staff_id', 'client_id', 'token', 'name', 'phone', 'phone_key', 'email', 'notes', 'starts_at', 'ends_at', 'status', 'payment_mode',
        'source', 'locale', 'total_cents', 'deposit_cents', 'refund_due_cents', 'cancelled_by', 'hold_expires_at', 'checked_in_at', 'completed_at', 'cancelled_at', 'reminded_at',
    ];

    protected $casts = [
        'starts_at' => 'datetime', 'ends_at' => 'datetime', 'hold_expires_at' => 'datetime', 'checked_in_at' => 'datetime', 'completed_at' => 'datetime',
        'cancelled_at' => 'datetime', 'reminded_at' => 'datetime', 'total_cents' => 'integer', 'deposit_cents' => 'integer', 'refund_due_cents' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (Appointment $a) {
            $a->token = $a->token ?: Str::random(32);
            $a->phone_key = $a->phone_key ?: Client::phoneKey($a->phone);
        });
    }

    public static function statusLabels(): array
    {
        return [
            'pending_payment' => __('Awaiting payment'), 'confirmed' => __('Confirmed'), 'checked_in' => __('Checked in'), 'completed' => __('Completed'),
            'cancelled' => __('Cancelled'), 'no_show' => __('No-show'), 'expired' => __('Expired'),
        ];
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(Staff::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(AppointmentService::class)->orderBy('sort');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->orderBy('paid_at')->orderBy('id');
    }

    public function isActive(): bool
    {
        return in_array($this->status, self::ACTIVE, true);
    }

    public function statusLabel(): string
    {
        return self::statusLabels()[$this->status] ?? ucfirst($this->status);
    }

    public function statusTone(): string
    {
        return match ($this->status) {
            'completed' => 'success', 'checked_in' => 'info', 'cancelled', 'no_show', 'expired' => 'neutral', 'pending_payment' => 'danger', default => 'warning',
        };
    }

    private function tzOrg()
    {
        return \Axcore\CoreSaas\Support\Tenant::id() === (int) $this->organization_id ? null : $this->organization;
    }

    public function localStart(): Carbon
    {
        return SalonTime::local($this->starts_at, $this->tzOrg());
    }

    public function localEnd(): Carbon
    {
        return SalonTime::local($this->ends_at, $this->tzOrg());
    }

    public function durationMinutes(): int
    {
        return (int) $this->starts_at->diffInMinutes($this->ends_at);
    }

    public function serviceNames(): string
    {
        return $this->lines->pluck('name')->implode(', ');
    }

    private function sumPayments(callable $filter): int
    {
        $rows = $this->relationLoaded('payments') ? $this->payments : $this->payments()->get();

        return (int) $rows->filter($filter)->sum('amount_cents');
    }

    /** Money received minus money refunded. */
    public function paidCents(): int
    {
        return $this->sumPayments(fn ($p) => ! $p->isRefund()) - $this->sumPayments(fn ($p) => $p->isRefund());
    }

    /** Net amount that came in through the online gateway (refundable through it). */
    public function onlinePaidCents(): int
    {
        return $this->sumPayments(fn ($p) => $p->method === 'online' && $p->online_payment_id && ! $p->isRefund())
            - $this->sumPayments(fn ($p) => $p->method === 'online' && $p->online_payment_id && $p->isRefund());
    }

    public function balanceCents(): int
    {
        return $this->isActive() || $this->status === 'completed' ? max(0, $this->total_cents - $this->paidCents()) : 0;
    }

    public function depositPaidCents(): int
    {
        return $this->deposit_cents > 0 ? min($this->deposit_cents, max(0, $this->paidCents())) : 0;
    }

    /** Paid online in one go: the amount due online is the whole total (no balance left for the salon). */
    public function isFullOnline(): bool
    {
        return $this->payment_mode === 'online' && $this->deposit_cents > 0 && $this->total_cents > 0 && $this->deposit_cents >= $this->total_cents;
    }

    public function depositPercent(): int
    {
        return $this->total_cents > 0 && $this->deposit_cents > 0 ? (int) round($this->deposit_cents * 100 / $this->total_cents) : 0;
    }
}
