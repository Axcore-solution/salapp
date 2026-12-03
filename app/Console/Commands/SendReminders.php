<?php

namespace App\Console\Commands;

use App\Mail\SalonMail;
use App\Models\Appointment;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

/** Emails clients a reminder for appointments in the next 24 hours (cuts no-shows). Scheduled every 30 minutes. */
class SendReminders extends Command
{
    protected $signature = 'salapp:send-reminders';

    protected $description = 'Email reminders for appointments starting within 24 hours';

    public function handle(): int
    {
        $sent = 0;
        Appointment::withoutGlobalScopes()->with('organization', 'staff', 'lines', 'payments')->where('status', 'confirmed')->whereNull('reminded_at')->whereNotNull('email')
            ->whereBetween('starts_at', [now()->addHour(), now()->addHours(24)])->each(function (Appointment $a) use (&$sent) {
                try {
                    Mail::to($a->email)->sendNow(SalonMail::reminder($a));
                    $a->update(['reminded_at' => now()]);
                    $sent++;
                } catch (\Throwable $e) {
                    report($e);
                }
            });
        $this->info("Sent {$sent} reminders.");

        return self::SUCCESS;
    }
}
