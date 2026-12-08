<?php

use App\Http\Controllers\AccountingController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\SignupController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DemoRequestController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PublicSalonController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\TeamController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => view('landing'))->name('home');

// Sitemap for the public marketing pages and the demo salon (portal and customer salons are not listed).
Route::get('/sitemap.xml', function () {
    $urls = ['/' => '1.0', '/signup' => '0.8', '/s/salapp-demo-salon' => '0.5'];
    $xml = '<?xml version="1.0" encoding="UTF-8"?>'.PHP_EOL.'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'.PHP_EOL;
    foreach ($urls as $path => $prio) {
        $xml .= '  <url><loc>https://salapp.axcore.org'.$path.'</loc><priority>'.$prio.'</priority></url>'.PHP_EOL;
    }

    return response($xml.'</urlset>'.PHP_EOL, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
})->name('sitemap');


// Portal language switch: remembered in a cookie and saved on the signed-in salon (so staff emails and exports follow it).
Route::get('/ui-language/{code}', function (string $code) {
    abort_unless(\Axcore\CoreSaas\Support\Locales::valid($code), 404);
    if ($org = auth()->user()?->organization) {
        $org->update(['locale' => $code]);
    }

    return back(fallback: '/')->withCookie(cookie('lang', $code, 60 * 24 * 365));
})->name('ui.lang');
Route::post('/demo-requests', [DemoRequestController::class, 'store'])->name('demo-requests.store')->middleware('throttle:10,1,demo');

// ---- Public (no login): salon page + booking, the client's own appointment page, calendar feeds ----
Route::get('/s/{slug}', [PublicSalonController::class, 'show'])->name('salon.public');
Route::get('/s/{slug}/slots', [PublicSalonController::class, 'slots'])->name('salon.slots')->middleware('throttle:60,1,slots');
Route::post('/s/{slug}/book', [PublicSalonController::class, 'book'])->name('salon.book')->middleware('throttle:12,1,book');
Route::get('/a/{token}', [PublicSalonController::class, 'appointment'])->name('appointments.public')->middleware('throttle:60,1,appt');
Route::get('/a/{token}/calendar.ics', [PublicSalonController::class, 'appointmentIcs'])->name('appointments.public.ics')->middleware('throttle:30,1,appt-ics');
Route::post('/a/{token}/cancel', [PublicSalonController::class, 'cancel'])->name('appointments.public.cancel')->middleware('throttle:10,1,cancel');
Route::get('/calendar/{token}.ics', [PublicSalonController::class, 'feed'])->name('calendar.feed')->middleware('throttle:60,1,feed');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:10,1,login');
    Route::get('/signup', [SignupController::class, 'show'])->name('signup');
    Route::get('/register', fn () => redirect()->route('signup'));
    Route::post('/signup', [SignupController::class, 'store'])->name('signup.store')->middleware(['throttle:5,1,signup-min', 'throttle:20,60,signup-hour']);
    Route::get('/forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'email'])->name('password.email')->middleware('throttle:5,1,forgot');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->name('password.update')->middleware('throttle:10,1,reset');
});
Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

// Help & support: outside the subscription check, so an ended trial can still reach us.
Route::middleware(['auth', 'tenant', 'share.tenant'])->group(fn () => \Axcore\CoreSaas\Support\SupportRoutes::register());

Route::middleware(['auth', 'tenant', 'share.tenant', \App\Http\Middleware\EnsureSalonSubscription::class])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'show'])->name('dashboard');

    // Calendar (staff users only ever get their own appointments)
    Route::get('/calendar', [CalendarController::class, 'index'])->name('calendar');
    Route::get('/calendar/events', [CalendarController::class, 'events'])->name('calendar.events')->middleware('throttle:120,1,cal-events');
    Route::get('/appointments/slots', [AppointmentController::class, 'slots'])->name('appointments.slots')->middleware('throttle:120,1,slots-portal');

    Route::get('/appointments', [AppointmentController::class, 'index'])->name('appointments.index');
    Route::get('/appointments/create', [AppointmentController::class, 'create'])->name('appointments.create');
    Route::post('/appointments', [AppointmentController::class, 'store'])->name('appointments.store')->middleware('throttle:60,1,appt-store');
    Route::whereNumber('appointment')->group(function () {
        Route::get('/appointments/{appointment}', [AppointmentController::class, 'show'])->name('appointments.show');
        Route::post('/appointments/{appointment}/reschedule', [AppointmentController::class, 'reschedule'])->name('appointments.reschedule')->middleware('throttle:60,1,resched');
        Route::post('/appointments/{appointment}/confirm', [AppointmentController::class, 'confirm'])->name('appointments.confirm');
        Route::post('/appointments/{appointment}/check-in', [AppointmentController::class, 'checkIn'])->name('appointments.checkin');
        Route::post('/appointments/{appointment}/complete', [AppointmentController::class, 'complete'])->name('appointments.complete');
        Route::post('/appointments/{appointment}/cancel', [AppointmentController::class, 'cancel'])->name('appointments.cancel');
        Route::post('/appointments/{appointment}/no-show', [AppointmentController::class, 'noShow'])->name('appointments.noshow');
        Route::post('/appointments/{appointment}/payments', [PaymentController::class, 'store'])->name('payments.store');
        Route::post('/appointments/{appointment}/refund-settled', [PaymentController::class, 'settleRefund'])->name('payments.refund-settled');
        Route::get('/appointments/{appointment}/invoice', [PaymentController::class, 'invoice'])->name('appointments.invoice');
    });
    Route::get('/payments/{payment}/receipt', [PaymentController::class, 'receipt'])->name('payments.receipt')->whereNumber('payment');

    Route::middleware('role:owner|reception')->group(function () {
        Route::get('/clients', [ClientController::class, 'index'])->name('clients.index');
        Route::whereNumber('client')->group(function () {
            Route::get('/clients/{client}', [ClientController::class, 'show'])->name('clients.show');
            Route::get('/clients/{client}/edit', [ClientController::class, 'edit'])->name('clients.edit');
            Route::put('/clients/{client}', [ClientController::class, 'update'])->name('clients.update');
        });
        Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
    });

    Route::get('/export/{dataset}', ExportController::class)->name('export')->whereIn('dataset', ExportController::DATASETS);

    Route::middleware('owner')->group(function () {
        Route::get('/services', [ServiceController::class, 'index'])->name('services.index');
        Route::get('/services/create', [ServiceController::class, 'create'])->name('services.create');
        Route::post('/services', [ServiceController::class, 'store'])->name('services.store');
        Route::post('/service-categories', [ServiceController::class, 'storeCategory'])->name('categories.store');
        Route::whereNumber('service')->group(function () {
            Route::get('/services/{service}/edit', [ServiceController::class, 'edit'])->name('services.edit');
            Route::put('/services/{service}', [ServiceController::class, 'update'])->name('services.update');
            Route::delete('/services/{service}', [ServiceController::class, 'destroy'])->name('services.destroy');
        });
        Route::whereNumber('category')->group(function () {
            Route::put('/service-categories/{category}', [ServiceController::class, 'updateCategory'])->name('categories.update');
            Route::delete('/service-categories/{category}', [ServiceController::class, 'destroyCategory'])->name('categories.destroy');
        });

        Route::get('/staff', [StaffController::class, 'index'])->name('staff.index');
        Route::get('/staff/create', [StaffController::class, 'create'])->name('staff.create');
        Route::post('/staff', [StaffController::class, 'store'])->name('staff.store');
        Route::whereNumber('staff')->group(function () {
            Route::get('/staff/{staff}/edit', [StaffController::class, 'edit'])->name('staff.edit');
            Route::put('/staff/{staff}', [StaffController::class, 'update'])->name('staff.update');
            Route::delete('/staff/{staff}', [StaffController::class, 'destroy'])->name('staff.destroy');
            Route::post('/staff/{staff}/time-off', [StaffController::class, 'addTimeOff'])->name('staff.timeoff.store');
        });
        Route::delete('/time-off/{timeOff}', [StaffController::class, 'removeTimeOff'])->name('staff.timeoff.destroy')->whereNumber('timeOff');

        Route::get('/team', [TeamController::class, 'index'])->name('team.index');
        Route::post('/team', [TeamController::class, 'store'])->name('team.store');
        Route::delete('/team/{user}', [TeamController::class, 'destroy'])->name('team.destroy')->whereNumber('user');

        Route::get('/accounting', [AccountingController::class, 'index'])->name('accounting.index');
        Route::post('/accounting/expenses', [AccountingController::class, 'storeExpense'])->name('accounting.expenses.store');
        Route::delete('/accounting/expenses/{expense}', [AccountingController::class, 'destroyExpense'])->name('accounting.expenses.destroy')->whereNumber('expense');
        Route::get('/accounting/report', [AccountingController::class, 'report'])->name('accounting.report');
        Route::get('/settings', [SettingsController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');
        Route::get('/billing', [BillingController::class, 'index'])->name('billing.index');
        Route::post('/billing/subscribe', [BillingController::class, 'subscribe'])->name('billing.subscribe');
        Route::post('/billing/cancel', [BillingController::class, 'cancel'])->name('billing.cancel');
        Route::get('/billing/paypal/return', [BillingController::class, 'returnFromPaypal'])->name('billing.paypal.return');
        Route::get('/billing/paypal/cancel', [BillingController::class, 'cancelFromPaypal'])->name('billing.paypal.cancel');
    });
});
