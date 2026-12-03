<?php

namespace App\Models;

use Axcore\CoreSaas\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    use BelongsToOrganization;

    public const METHODS = ['cash', 'card', 'bank_transfer', 'online'];
    public const KINDS = ['deposit', 'balance', 'full', 'refund'];

    protected $fillable = ['organization_id', 'appointment_id', 'transaction_id', 'method', 'kind', 'amount_cents', 'currency', 'online_payment_id', 'reference', 'note', 'paid_at', 'user_id'];

    protected $casts = ['paid_at' => 'datetime', 'amount_cents' => 'integer'];

    public static function methodLabels(): array
    {
        return ['cash' => __('Cash'), 'card' => __('Card at the salon'), 'bank_transfer' => __('Bank transfer'), 'online' => __('Online')];
    }

    public static function kindLabels(): array
    {
        return ['deposit' => __('Deposit'), 'balance' => __('Balance'), 'full' => __('Full payment'), 'refund' => __('Refund')];
    }

    public static function methodLabel(?string $m): string
    {
        return self::methodLabels()[(string) $m] ?? (string) $m;
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isRefund(): bool
    {
        return $this->kind === 'refund';
    }

    public function amount(): float
    {
        return $this->amount_cents / 100;
    }
}
