<?php

namespace App\Support;

/**
 * Pure rules for which payment choices a client is offered when booking online (no database, no framework).
 *
 *  payment_methods: cash_only | online_only | both
 *  online_options:  deposit_only | full_only | deposit_or_full   (only used when online is accepted)
 *
 * A choice is one of: cash (pay at the salon, never a deposit), deposit (online, deposit_percent of the total), full (online, whole total).
 * When online cannot work (no active gateway, or a currency the gateways do not support) the only choice left is cash.
 */
final class PaymentOptions
{
    public const METHODS = ['cash_only', 'online_only', 'both'];
    public const ONLINE = ['deposit_only', 'full_only', 'deposit_or_full'];
    public const CHOICES = ['cash', 'deposit', 'full'];

    /** @return list<string> ordered subset of cash|deposit|full */
    public static function choices(string $methods, string $options, int $depositPercent, bool $onlineAvailable): array
    {
        if (! $onlineAvailable || $methods === 'cash_only' || ! in_array($methods, self::METHODS, true)) {
            return ['cash'];
        }
        $online = match ($options) {
            'full_only' => ['full'],
            'deposit_or_full' => ['deposit', 'full'],
            default => ['deposit'],
        };
        if ($depositPercent < 1 || $depositPercent > 99) {
            $online = array_values(array_diff($online, ['deposit']));
        }
        if (! $online) {
            return ['cash'];
        }

        return $methods === 'online_only' ? $online : array_merge(['cash'], $online);
    }

    public static function includesDeposit(string $options): bool
    {
        return in_array($options, ['deposit_only', 'deposit_or_full'], true);
    }

    /** True when the salon asked for online payment but the public page will fall back to cash. */
    public static function onlineWanted(string $methods): bool
    {
        return in_array($methods, ['online_only', 'both'], true);
    }

    /** Amount due online now, in cents (always computed server-side). */
    public static function amountDue(string $choice, int $totalCents, int $depositPercent): int
    {
        return match ($choice) {
            'full' => max(0, $totalCents),
            'deposit' => (int) round(max(0, $totalCents) * min(100, max(0, $depositPercent)) / 100),
            default => 0,
        };
    }
}
