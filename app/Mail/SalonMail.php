<?php

namespace App\Mail;

use App\Models\Appointment;
use App\Services\Cancellations;
use App\Support\Fmt;
use App\Support\Ics;
use Axcore\CoreSaas\Mail\BrandedMailable;
use Axcore\CoreSaas\Models\Organization;
use Axcore\CoreSaas\Support\Locales;

/** All Salapp emails: branded with the salon, optional calendar attachment. */
class SalonMail extends BrandedMailable
{
    public ?string $ics = null;

    public function build(): static
    {
        $m = parent::build();
        if ($this->ics) {
            $m->attachData($this->ics, 'appointment.ics', ['mime' => 'text/calendar; charset=UTF-8; method=PUBLISH']);
        }

        return $m;
    }

    /** Clients get their booking language, salon staff the salon's language. */
    private static function loc(Appointment $a, bool $staff): string
    {
        $org = $a->organization;

        return $staff ? Fmt::orgLocale($org) : (Locales::valid($a->locale) ? $a->locale : Fmt::orgLocale($org));
    }

    private static function money(Appointment $a, int $cents): string
    {
        return Fmt::money($cents / 100, $a->organization->currency);
    }

    private static function details(Appointment $a, bool $forSalon = false): string
    {
        $s = $a->localStart();
        $e = $a->localEnd();
        $rows = [
            __('When') => __(':date at :time', ['date' => Fmt::longDate($s), 'time' => Fmt::time($s)]).' - '.Fmt::time($e),
            __('Services') => $a->lines->pluck('name')->implode(', '),
            __('With') => $a->staff?->name,
            __('Total') => self::money($a, $a->total_cents),
        ];
        if ($a->payment_mode === 'online' && $a->deposit_cents > 0) {
            $rows[$a->isFullOnline() ? __('Paid online (in full)') : __('Paid online')] = self::money($a, max(0, $a->paidCents()));
            if (! $a->isFullOnline() || $a->balanceCents() > 0) {
                $rows[__('Due at the salon')] = self::money($a, $a->balanceCents());
            }
        } else {
            $rows[__('Payment')] = __('Pay at the salon');
        }
        if ($forSalon) {
            $rows[__('Client')] = $a->name.' · '.$a->phone.($a->email ? ' · '.$a->email : '');
            if ($a->notes) {
                $rows[__('Notes')] = $a->notes;
            }
        }
        $html = '<table role="presentation" cellpadding="0" cellspacing="0" style="margin:14px 0;background:#f6f1f4;border-radius:10px;width:100%"><tr><td style="padding:14px 16px;font-size:14px;line-height:1.8;color:#2b1c26">';
        foreach ($rows as $k => $v) {
            $html .= '<b>'.e($k).':</b> '.e((string) $v).'<br>';
        }

        return $html.'</td></tr></table>';
    }

    public static function bookedForClient(Appointment $a): self
    {
        $loc = self::loc($a, false);

        return Fmt::in($loc, function () use ($a, $loc) {
            $org = $a->organization;
            $html = '<p>'.e(__('Hi :name,', ['name' => $a->name])).'</p><p>'.__('Your appointment at :salon is confirmed.', ['salon' => '<b>'.e($org->name).'</b>']).'</p>'.self::details($a)
                .'<p><a href="'.e(route('appointments.public', $a->token)).'" style="display:inline-block;background:'.e($org->brandColor()).';color:#fff;padding:11px 18px;border-radius:9px;text-decoration:none;font-weight:bold">'.e(__('View or cancel your appointment')).'</a></p>'
                .'<p style="font-size:13px;color:#6b5a65">'.e(__('A calendar file is attached so you can add it to your phone.')).'</p>';
            $m = new self($org, __('Appointment confirmed: :datetime', ['datetime' => Fmt::shortDateTime($a->localStart())]), $html);
            $m->ics = Ics::calendar(__('Appointments'), [$a]);

            return $m->locale($loc);
        });
    }

    public static function bookedForSalon(Appointment $a): self
    {
        $loc = self::loc($a, true);

        return Fmt::in($loc, function () use ($a, $loc) {
            $org = $a->organization;
            $html = '<p>'.e(__('You have a new booking.')).'</p>'.self::details($a, true)
                .'<p><a href="'.e(route('calendar', ['date' => $a->localStart()->toDateString()])).'" style="color:'.e($org->brandColor()).';font-weight:bold">'.e(__('Open the calendar')).'</a></p>';
            $m = new self($org, __('New booking: :name, :datetime', ['name' => $a->name, 'datetime' => Fmt::shortDateTime($a->localStart())]), $html);
            $m->ics = Ics::calendar(__('Appointments'), [$a], true);

            return $m->locale($loc);
        });
    }

    public static function cancelled(Appointment $a, bool $forSalon, array $outcome): self
    {
        $loc = self::loc($a, $forSalon);

        return Fmt::in($loc, function () use ($a, $forSalon, $loc, $outcome) {
            $org = $a->organization;
            $money = fn (int $c) => self::money($a, $c);
            $outcomeText = \App\Support\RefundPolicy::describe($outcome, $money);
            if ($outcome['cash_due_cents'] > 0) {
                $outcomeText .= ' '.__(':amount of it was paid at the salon and is refunded in person.', ['amount' => $money($outcome['cash_due_cents'])]);
            }
            $html = '<p>'.e($forSalon ? __('This appointment was cancelled.') : __('Hi :name, your appointment was cancelled.', ['name' => $a->name])).'</p>'.self::details($a, $forSalon)
                .($outcomeText ? '<p><b>'.e(__('Refund')).':</b> '.e($outcomeText).'</p>' : '');
            $m = new self($org, __('Appointment cancelled: :datetime', ['datetime' => Fmt::shortDateTime($a->localStart())]), $html);
            $m->ics = Ics::calendar(__('Appointments'), [$a], $forSalon);

            return $m->locale($loc);
        });
    }

    public static function reminder(Appointment $a): self
    {
        $loc = self::loc($a, false);

        return Fmt::in($loc, function () use ($a, $loc) {
            $org = $a->organization;
            $html = '<p>'.e(__('Hi :name,', ['name' => $a->name])).'</p><p>'.__('A friendly reminder of your appointment at :salon.', ['salon' => '<b>'.e($org->name).'</b>']).'</p>'.self::details($a)
                .'<p><a href="'.e(route('appointments.public', $a->token)).'" style="color:'.e($org->brandColor()).';font-weight:bold">'.e(__('View or cancel your appointment')).'</a></p>';

            return (new self($org, __('Reminder: your appointment :datetime', ['datetime' => Fmt::shortDateTime($a->localStart())]), $html))->locale($loc);
        });
    }
}
