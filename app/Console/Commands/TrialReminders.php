<?php

namespace App\Console\Commands;

use App\Mail\TrialMail;
use App\Models\User;
use Axcore\CoreSaas\Models\PlanSubscription;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Emails the owner 3 days before the free trial ends ("d3") and on the day it ends ("d0"), once each (marker rows in trial_reminders).
 * Scheduled daily.
 */
class TrialReminders extends Command
{
    protected $signature = 'salapp:trial-reminders {--org= : Only this organization id (used by tests)}';

    protected $description = 'Email owners whose free trial ends in 3 days or ends today';

    public function handle(): int
    {
        $sent = 0;
        $subs = PlanSubscription::with('organization')->where('status', 'trialing')->whereNotNull('trial_ends_at')
            ->where('trial_ends_at', '<=', now()->addDays(3))->where('trial_ends_at', '>', now()->subDays(3))
            ->when($this->option('org'), fn ($q, $id) => $q->where('organization_id', (int) $id))->get();

        foreach ($subs as $sub) {
            $org = $sub->organization;
            if (! $org) {
                continue;
            }
            $ends = $sub->trial_ends_at;
            $kind = ($ends->isPast() || $ends->isSameDay(now())) ? 'd0' : 'd3';
            if (DB::table('trial_reminders')->where('organization_id', $org->id)->where('kind', $kind)->exists()) {
                continue;
            }
            $owner = User::where('organization_id', $org->id)->role('owner')->orderBy('id')->first();
            if (! $owner) {
                continue;
            }
            try {
                Mail::to($owner->email)->sendNow(TrialMail::reminder($org, $owner->name, $kind === 'd0'));
            } catch (\Throwable $e) {
                report($e);
                $this->warn("Could not email {$owner->email}: {$e->getMessage()}");

                continue;
            }
            DB::table('trial_reminders')->insertOrIgnore(['organization_id' => $org->id, 'kind' => $kind, 'sent_at' => now()]);
            $sent++;
        }

        $this->info("Trial reminders sent: {$sent}");

        return self::SUCCESS;
    }
}
