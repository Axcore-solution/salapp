<?php

namespace App\Support;

use Axcore\CoreSaas\Support\Currencies;
use Axcore\CoreSaas\Support\Locales;
use Axcore\CoreSaas\Support\Tenant;
use Illuminate\Support\Carbon;

/** Locale-aware dates, times, numbers and money for every screen, email and export. All take an optional locale (default: current). */
final class Fmt
{
    private const DATE = ['en_US' => 'M j, Y', 'en_GB' => 'j M Y', 'it' => 'j M Y', 'de' => 'd.m.Y', 'pt' => 'd/m/Y'];

    private const LONG = ['en_US' => 'l, F j, Y', 'en_GB' => 'l, j F Y', 'it' => 'l j F Y', 'de' => 'l, j. F Y', 'pt' => 'l, j \d\e F \d\e Y'];

    private const SHORT_LONG = ['en_US' => 'D, M j, Y', 'en_GB' => 'D, j M Y', 'it' => 'D j M Y', 'de' => 'D, d.m.Y', 'pt' => 'D, d/m/Y'];

    private const DAYMON = ['en_US' => 'M j', 'en_GB' => 'j M', 'it' => 'j M', 'de' => 'j. M', 'pt' => 'j M'];

    public static function loc(?string $locale = null): string
    {
        return Locales::valid($locale) ? $locale : Locales::current();
    }

    private static function f(mixed $d, string $format, ?string $locale): string
    {
        if ($d === null || $d === '') {
            return '';
        }
        $locale = self::loc($locale);

        return Carbon::parse($d)->locale(Locales::base($locale))->translatedFormat($format);
    }

    private static function pick(array $map, ?string $locale): string
    {
        return $map[self::loc($locale)];
    }

    /** "Jun 27, 2026" / "27 Jun 2026" / "27.06.2026" */
    public static function date(mixed $d, ?string $locale = null): string
    {
        return self::f($d, self::pick(self::DATE, $locale), $locale);
    }

    /** "Saturday, June 27, 2026" and equivalents. */
    public static function longDate(mixed $d, ?string $locale = null): string
    {
        return self::f($d, self::pick(self::LONG, $locale), $locale);
    }

    /** "Sat, Jun 27, 2026" and equivalents. */
    public static function shortLongDate(mixed $d, ?string $locale = null): string
    {
        return self::f($d, self::pick(self::SHORT_LONG, $locale), $locale);
    }

    /** "Jun 27" / "27 Jun" */
    public static function dayMonth(mixed $d, ?string $locale = null): string
    {
        return self::f($d, self::pick(self::DAYMON, $locale), $locale);
    }

    /** "2:30 PM" (en_US) or "14:30". */
    public static function time(mixed $d, ?string $locale = null): string
    {
        return self::f($d, self::loc($locale) === 'en_US' ? 'g:i A' : 'H:i', $locale);
    }

    public static function dateTime(mixed $d, ?string $locale = null): string
    {
        return $d ? self::date($d, $locale).' '.self::time($d, $locale) : '';
    }

    /** Compact for subjects: "Jun 27, 2:30 PM" */
    public static function shortDateTime(mixed $d, ?string $locale = null): string
    {
        return $d ? self::dayMonth($d, $locale).', '.self::time($d, $locale) : '';
    }

    public static function monthYear(mixed $d, ?string $locale = null): string
    {
        return self::f($d, 'M Y', $locale);
    }

    public static function month(mixed $d, ?string $locale = null): string
    {
        return self::f($d, 'M', $locale);
    }

    public static function weekday(mixed $d, ?string $locale = null): string
    {
        return self::f($d, 'D', $locale);
    }

    public static function weekdayLong(mixed $d, ?string $locale = null): string
    {
        return self::f($d, 'l', $locale);
    }

    /** Salon currency code (organization currency, USD fallback). */
    public static function currency(): string
    {
        return Currencies::normalize(Tenant::current()?->currency);
    }

    /** Money in the salon currency formatted for the language. $pdf uses the PDF-safe symbol. */
    public static function money(float $amount, ?string $currency = null, ?string $locale = null, bool $pdf = false): string
    {
        return Currencies::format($amount, $currency ?? self::currency(), self::loc($locale), $pdf);
    }

    public static function symbol(?string $currency = null, bool $pdf = false): string
    {
        return Currencies::symbol($currency ?? self::currency(), $pdf);
    }

    public static function number(float $n, int $decimals = 0, ?string $locale = null): string
    {
        return Currencies::number($n, $decimals, self::loc($locale));
    }

    /** Raw machine-safe decimal for CSV and input values, always "1234.50". */
    public static function raw(float $n, ?string $currency = null): string
    {
        $dec = Currencies::ALL[Currencies::normalize($currency ?? self::currency())][3];

        return number_format($n, $dec, '.', '');
    }

    /** Runs a callback in another locale (emails, ICS, PDFs for a client's language). */
    public static function in(?string $locale, \Closure $fn): mixed
    {
        $locale = self::loc($locale);
        $prevCarbon = Carbon::getLocale();
        $prevApp = app()->getLocale();
        try {
            app()->setLocale($locale);
            Carbon::setLocale(Locales::base($locale));

            return $fn();
        } finally {
            app()->setLocale($prevApp);
            Carbon::setLocale($prevCarbon);
        }
    }

    /** Salon (staff) locale for an organization. */
    public static function orgLocale($org): string
    {
        return Locales::valid($org?->locale) ? $org->locale : Locales::DEFAULT;
    }
}
