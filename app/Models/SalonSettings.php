<?php

namespace App\Models;

use Axcore\CoreSaas\Concerns\BelongsToOrganization;
use Axcore\CoreSaas\Models\Organization;
use Illuminate\Database\Eloquent\Model;

/** Per-salon rules: timezone, booking rules, deposit and refund policy. One row per organization. */
class SalonSettings extends Model
{
    use BelongsToOrganization;

    protected $table = 'salon_settings';

    protected $fillable = [
        'organization_id', 'timezone', 'slot_step', 'lead_hours', 'max_days', 'buffer_minutes', 'deposit_percent', 'payment_methods', 'online_options', 'public_enabled',
        'refunds_enabled', 'refund_window_hours', 'late_cancel_fee_type', 'late_cancel_fee_value', 'late_cancel_fee_basis', 'no_show_keeps_deposit', 'refund_policy_text', 'notify_email',
    ];

    protected $casts = [
        'slot_step' => 'integer', 'lead_hours' => 'integer', 'max_days' => 'integer', 'buffer_minutes' => 'integer', 'deposit_percent' => 'integer',
        'public_enabled' => 'boolean', 'refunds_enabled' => 'boolean', 'refund_window_hours' => 'integer', 'late_cancel_fee_value' => 'integer', 'no_show_keeps_deposit' => 'boolean',
    ];

    /** @var array<int, self> */
    private static array $cache = [];

    public static function defaults(): array
    {
        return [
            'timezone' => 'UTC', 'slot_step' => 15, 'lead_hours' => 2, 'max_days' => 60, 'buffer_minutes' => 0, 'deposit_percent' => 30, 'payment_methods' => 'both', 'online_options' => 'deposit_only',
            'public_enabled' => true, 'refunds_enabled' => true, 'refund_window_hours' => 24, 'late_cancel_fee_type' => 'none',
            'late_cancel_fee_value' => 0, 'late_cancel_fee_basis' => 'total', 'no_show_keeps_deposit' => true,
        ];
    }

    /** Settings of an organization (created with defaults on first use). */
    public static function for(Organization|int $org): self
    {
        $id = $org instanceof Organization ? $org->id : $org;

        return self::$cache[$id] ??= static::withoutGlobalScopes()->firstOrCreate(['organization_id' => $id], self::defaults());
    }

    public static function forget(): void
    {
        self::$cache = [];
    }

    protected static function booted(): void
    {
        static::saved(fn () => self::$cache = []);
    }
}
