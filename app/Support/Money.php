<?php

namespace App\Support;

final class Money
{
    /** Salon currency, formatted for the current language (PDF-safe symbols with $pdf). */
    public static function format(float $amount, ?string $currency = null, ?string $locale = null, bool $pdf = false): string
    {
        return Fmt::money($amount, $currency, $locale, $pdf);
    }

    public static function symbol(?string $currency = null): string
    {
        return Fmt::symbol($currency);
    }

    /** Round "nice" axis maximum and step for charts. */
    public static function niceScale(float $max, int $ticks = 4): array
    {
        if ($max <= 0) {
            return ['max' => $ticks, 'step' => 1];
        }

        $raw = $max / $ticks;
        $mag = 10 ** floor(log10($raw));
        $norm = $raw / $mag;
        $nice = $norm <= 1 ? 1 : ($norm <= 2 ? 2 : ($norm <= 2.5 ? 2.5 : ($norm <= 5 ? 5 : 10)));
        $step = $nice * $mag;

        return ['max' => $step * $ticks, 'step' => $step];
    }

    public static function short(float $value): string
    {
        $abs = abs($value);

        $k = round($value / 1_000, 1);

        return match (true) {
            $abs >= 1_000_000 => Fmt::number(round($value / 1_000_000, 1), 1).'M',
            $abs >= 1_000 => Fmt::number($k, $k == floor($k) ? 0 : 1).'k',
            default => Fmt::number(round($value)),
        };
    }
}
