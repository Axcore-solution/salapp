<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\TrialMail;
use App\Models\SalonSettings;
use App\Services\SalonProvisioner;
use Axcore\CoreSaas\Support\Currencies;
use Axcore\CoreSaas\Support\Locales;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;

/** Self-serve signup: creates a salon + owner and starts the 14-day free trial (full access, no card). */
class SignupController extends Controller
{
    private const DISPOSABLE = ['mailinator.com', 'guerrillamail.com', '10minutemail.com', 'tempmail.com', 'yopmail.com', 'trashmail.com', 'getnada.com', 'sharklasers.com'];

    /** Forms submitted faster than this (seconds) are bots. */
    private const MIN_SECONDS = 2;

    public function show()
    {
        return view('auth.signup', ['stamp' => Crypt::encryptString((string) time())]);
    }

    public function store(Request $request, SalonProvisioner $provisioner): RedirectResponse
    {
        // Honeypot and time-trap: bots get a generic error and nothing is created.
        $stampOk = false;
        try {
            $stampOk = (time() - (int) Crypt::decryptString((string) $request->input('stamp'))) >= self::MIN_SECONDS;
        } catch (\Throwable $e) {
            $stampOk = false;
        }
        if (filled($request->input('website')) || ! $stampOk) {
            return back()->withInput($request->except('password', 'stamp'))->withErrors(['email' => __('Something went wrong. Please wait a moment and try again.')]);
        }

        $request->merge([
            'business_name' => trim(strip_tags((string) $request->input('business_name'))),
            'name' => trim(strip_tags((string) $request->input('name'))),
            'email' => mb_strtolower(trim((string) $request->input('email'))),
            'phone' => trim(strip_tags((string) $request->input('phone'))) ?: null,
        ]);
        $data = $request->validate([
            'business_name' => ['required', 'string', 'min:2', 'max:120'],
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'email', 'max:160'],
            'password' => ['required', 'string', 'min:8', 'max:72'],
            'phone' => ['nullable', 'string', 'max:40', 'regex:/^[0-9+()\-.\s]*$/'],
            'timezone' => ['nullable', 'string', 'max:64'],
            'terms' => ['accepted'],
        ], [
            'terms.accepted' => __('Please accept the Terms and Privacy Policy to continue.'),
            'phone.regex' => __('Please enter a valid phone number.'),
            'password.min' => __('Your password needs at least 8 characters.'),
        ]);

        $domain = substr(strrchr($data['email'], '@') ?: '@', 1);
        if (in_array($domain, self::DISPOSABLE, true)) {
            return back()->withInput($request->except('password', 'stamp'))->withErrors(['email' => __('Please use your real business email, not a disposable address.')]);
        }
        if (SalonProvisioner::emailTaken($data['email'])) {
            return back()->withInput($request->except('password', 'stamp'))->withErrors(['email' => __('An account with this email already exists. Log in or reset your password.')]);
        }

        $country = (string) $request->attributes->get('country');
        $tz = SalonProvisioner::validTimezone($data['timezone'] ?? null) ? $data['timezone'] : SalonProvisioner::timezoneFor($country);
        $cur = Currencies::normalize($request->attributes->get('display_currency'));

        ['org' => $org, 'user' => $user] = $provisioner->create([
            'name' => $data['business_name'], 'owner_name' => $data['name'], 'email' => $data['email'], 'password' => $data['password'],
            'timezone' => $tz, 'currency' => $cur, 'locale' => Locales::current(), 'phone' => $data['phone'] ?? null, 'staff' => true,
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        $this->notify($org, $user, $country);

        return redirect()->route('dashboard')->with('status', __('Welcome to Salapp! Your 14-day free trial has started.'));
    }

    /** Welcome email to the owner + a heads-up to Axcore. Failures are logged, never shown. */
    private function notify($org, $user, string $country): void
    {
        try {
            Mail::to($user->email)->sendNow(TrialMail::welcome($org, $user->name));
        } catch (\Throwable $e) {
            report($e);
        }
        if (str_ends_with($user->email, '@axcore-e2e.test')) {
            return;
        }
        try {
            $rows = ['Product' => 'Salapp', 'Salon' => $org->name, 'Owner' => $user->name, 'Email' => $user->email, 'Country' => $country ?: '-', 'Currency / timezone' => $org->currency.' / '.SalonSettings::for($org)->timezone];
            $html = '<p><b>New Salapp free trial</b></p>'.collect($rows)->map(fn ($v, $k) => '<p style="margin:2px 0">'.e($k).': '.e((string) $v).'</p>')->implode('');
            Mail::html($html, fn ($m) => $m->to(config('mail.demo_requests_to', 'perfect.fahad@gmail.com'))->subject('New Salapp trial: '.$org->name));
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
