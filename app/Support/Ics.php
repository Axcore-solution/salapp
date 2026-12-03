<?php

namespace App\Support;

use App\Models\Appointment;
use Illuminate\Support\Carbon;

/** Calendar files and links, so appointments land in Google Calendar, Outlook or Apple Calendar. Times are UTC in the files. */
final class Ics
{
    private static function esc(string $s): string
    {
        return str_replace(["\\", ";", ",", "\r\n", "\n"], ["\\\\", "\\;", "\\,", "\\n", "\\n"], $s);
    }

    private static function stamp(Carbon $d): string
    {
        return $d->copy()->utc()->format('Ymd\THis\Z');
    }

    /** Folds lines to 75 octets as the iCalendar spec requires. */
    private static function fold(string $line): string
    {
        $out = '';
        while (strlen($line) > 74) {
            $out .= mb_strcut($line, 0, 74)."\r\n ";
            $line = mb_strcut($line, 74);
        }

        return $out.$line;
    }

    public static function describe(Appointment $a): array
    {
        $a->loadMissing('organization', 'lines', 'staff');
        $org = $a->organization;
        $summary = __('Appointment at :salon', ['salon' => $org->name]);
        $place = trim($org->name.($org->address ? ', '.$org->address : ''));
        $desc = $a->lines->pluck('name')->implode(', ').($a->staff ? "\n".__('With').': '.$a->staff->name : '')."\n".__('Manage').': '.route('appointments.public', $a->token);

        return [$summary, $place, $desc];
    }

    public static function event(Appointment $a, bool $forSalon = false): string
    {
        [$summary, $place, $desc] = self::describe($a);
        if ($forSalon) {
            $summary = $a->name.' ('.$a->lines->pluck('name')->implode(', ').')';
            $desc = __('Client').': '.$a->name.' '.$a->phone."\n".$desc;
        }

        $lines = [
            'BEGIN:VEVENT',
            'UID:appt-'.$a->id.'-'.substr($a->token, 0, 8).'@salapp.axcore.org',
            'DTSTAMP:'.self::stamp(now()),
            'DTSTART:'.self::stamp($a->starts_at),
            'DTEND:'.self::stamp($a->ends_at),
            'SUMMARY:'.self::esc($summary),
            'LOCATION:'.self::esc($place),
            'DESCRIPTION:'.self::esc($desc),
            'STATUS:'.(in_array($a->status, ['cancelled', 'expired'], true) ? 'CANCELLED' : 'CONFIRMED'),
            'BEGIN:VALARM', 'ACTION:DISPLAY', 'DESCRIPTION:'.self::esc(__('Appointment reminder')), 'TRIGGER:-PT60M', 'END:VALARM',
            'END:VEVENT',
        ];

        return implode("\r\n", array_map([self::class, 'fold'], $lines))."\r\n";
    }

    public static function calendar(string $name, iterable $appointments, bool $forSalon = false): string
    {
        $body = '';
        foreach ($appointments as $a) {
            $body .= self::event($a, $forSalon);
        }

        return "BEGIN:VCALENDAR\r\nVERSION:2.0\r\nPRODID:-//Axcore Solutions//Salapp//EN\r\nCALSCALE:GREGORIAN\r\nMETHOD:PUBLISH\r\nX-WR-CALNAME:".self::esc($name)."\r\n".$body."END:VCALENDAR\r\n";
    }

    public static function googleLink(Appointment $a): string
    {
        [$summary, $place, $desc] = self::describe($a);

        return 'https://calendar.google.com/calendar/render?'.http_build_query([
            'action' => 'TEMPLATE', 'text' => $summary,
            'dates' => self::stamp($a->starts_at).'/'.self::stamp($a->ends_at), 'details' => $desc, 'location' => $place,
        ]);
    }

    public static function outlookLink(Appointment $a): string
    {
        [$summary, $place, $desc] = self::describe($a);

        return 'https://outlook.live.com/calendar/0/deeplink/compose?'.http_build_query([
            'path' => '/calendar/action/compose', 'rru' => 'addevent', 'subject' => $summary,
            'startdt' => $a->starts_at->copy()->utc()->format('Y-m-d\TH:i:s\Z'), 'enddt' => $a->ends_at->copy()->utc()->format('Y-m-d\TH:i:s\Z'),
            'body' => $desc, 'location' => $place,
        ]);
    }
}
