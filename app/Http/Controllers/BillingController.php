<?php

namespace App\Http\Controllers;

use Axcore\CoreSaas\Exceptions\BillingException;
use Axcore\CoreSaas\Services\LicenseBilling;
use Axcore\CoreSaas\Support\Currencies;
use Axcore\CoreSaas\Support\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Subscription billing through the central hub (license.axcore.org); the hub owns Stripe/PayPal and the prices. */
class BillingController extends Controller
{
    public function index(Request $request, LicenseBilling $billing): View|RedirectResponse
    {
        $organization = Tenant::current();

        // The hub sends the customer back here with ?billing=success|cancelled.
        if ($request->query('billing') === 'success') {
            try {
                $subscription = $billing->sync($organization);
                $flash = $subscription?->isActive() && $subscription->status === 'active'
                    ? ['status', __('core-saas::billing.success')]
                    : ['status', __('core-saas::billing.pending')];
            } catch (BillingException) {
                $flash = ['status', __('core-saas::billing.pending')];
            }

            return redirect()->route('billing.index')->with(...$flash);
        }

        if ($request->query('billing') === 'cancelled') {
            return redirect()->route('billing.index')->with('status', __('core-saas::billing.checkout_cancelled'));
        }

        $subscription = $organization->activeSubscription;
        $currency = $organization->billingCurrency();
        $prices = Currencies::PRICES[$currency];

        return view('billing.index', compact('organization', 'subscription', 'currency', 'prices'));
    }

    public function subscribe(Request $request, LicenseBilling $billing): RedirectResponse
    {
        $data = $request->validate([
            'plan' => ['required', 'in:monthly,yearly'],
            'provider' => ['required', 'in:stripe,paypal'],
        ]);
        $organization = Tenant::current();

        try {
            $url = $billing->checkout($organization, $data['plan'], $data['provider'], $organization->billingCurrency());
        } catch (BillingException $e) {
            return redirect()->route('billing.index')->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            report($e);

            return redirect()->route('billing.index')->with('error', __('core-saas::billing.unavailable'));
        }

        return redirect()->away($url);
    }

    public function cancel(LicenseBilling $billing): RedirectResponse
    {
        $organization = Tenant::current();

        try {
            $billing->cancel($organization);
        } catch (BillingException $e) {
            return redirect()->route('billing.index')->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            report($e);

            return redirect()->route('billing.index')->with('error', __('core-saas::billing.unavailable'));
        }

        try {
            $billing->sync($organization); // the hub's webhook usually beats us to it; this makes the page right immediately
        } catch (\Throwable) {
        }

        return redirect()->route('billing.index')->with('status', __('core-saas::billing.cancel_done'));
    }

    /** Legacy PayPal return URLs: harmless redirects into the hub flow's landing handling. */
    public function returnFromPaypal(): RedirectResponse
    {
        return redirect()->route('billing.index', ['billing' => 'success']);
    }

    public function cancelFromPaypal(): RedirectResponse
    {
        return redirect()->route('billing.index', ['billing' => 'cancelled']);
    }
}
