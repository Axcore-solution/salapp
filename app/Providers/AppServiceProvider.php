<?php

namespace App\Providers;

use App\Models\Appointment;
use App\Services\OnlinePaymentHandler;
use Axcore\CoreSaas\Events\OnlinePaymentRefunded;
use Axcore\CoreSaas\Events\OnlinePaymentSucceeded;
use Axcore\CoreSaas\Support\Tenant;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        // Usage numbers reported hourly to license.axcore.org.
        \Axcore\CoreSaas\Services\LicenseReporter::metricsUsing(function ($org) {
            $count = fn (string $t, ?\Closure $cb = null) => (int) ($cb ? $cb(DB::table($t)->where('organization_id', $org->id)) : DB::table($t)->where('organization_id', $org->id))->count();
            $ledger = fn (string $dir) => (int) DB::table('transactions')->where('organization_id', $org->id)->where('direction', $dir)->sum('amount_cents');

            return [
                'clients' => $count('clients'),
                'appointments' => $count('appointments'),
                'appointments_30d' => $count('appointments', fn ($q) => $q->where('created_at', '>=', now()->subDays(30))),
                'services' => $count('services'),
                'staff' => $count('staff'),
                'payments' => $count('payments', fn ($q) => $q->where('kind', '!=', 'refund')),
                'revenue' => (int) round(($ledger('credit') - $ledger('debit')) / 100),
            ];
        });

        // Online payments: confirm bookings on payment, book refunds, and send the client back to their appointment.
        Event::listen(OnlinePaymentSucceeded::class, [OnlinePaymentHandler::class, 'succeeded']);
        Event::listen(OnlinePaymentRefunded::class, [OnlinePaymentHandler::class, 'refunded']);
        OnlinePaymentHandler::register();

        $version = (string) @filemtime(public_path('assets/app.css')).@filemtime(public_path('assets/app.js')).@filemtime(public_path('assets/calendar.js'));
        View::share('assetVersion', substr(md5($version), 0, 8));

        View::composer('layouts.app', function ($view) {
            $org = Tenant::current();
            $view->with([
                'subscription' => $org?->activeSubscription,
                'overdueCount' => $org ? Appointment::where('status', 'checked_in')->count() : 0,
            ]);
        });

        ResetPassword::toMailUsing(function ($notifiable, string $token) {
            $url = url(route('password.reset', ['token' => $token, 'email' => $notifiable->getEmailForPasswordReset()], false));

            return (new MailMessage)
                ->subject(__('Reset your Salapp password'))
                ->greeting(__('Hi :name,', ['name' => $notifiable->name]))
                ->line(__('We received a request to reset the password of your account.'))
                ->action(__('Choose a new password'), $url)
                ->line(__('If you did not ask for this, you can ignore this email.'))
                ->salutation(__('The Salapp team'));
        });
    }
}
