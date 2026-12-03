<?php

namespace Tests\Support;

use App\Models\SalonSettings;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Staff;
use App\Models\User;
use Axcore\CoreSaas\Contracts\PaymentGateway as GatewayContract;
use Axcore\CoreSaas\Models\OnlinePayment;
use Axcore\CoreSaas\Models\OnlineRefund;
use Axcore\CoreSaas\Models\Organization;
use Axcore\CoreSaas\Models\PaymentGateway;
use Axcore\CoreSaas\Models\PlanSubscription;
use Axcore\CoreSaas\Services\OnlinePayments;
use Axcore\CoreSaas\Support\Tenant;
use Spatie\Permission\Models\Role;

/** Test helpers: a salon with staff, a menu and (optionally) a fake online-payment gateway. */
trait MakesSalon
{
    protected Organization $org;
    protected User $owner;
    protected Staff $maya;
    protected Staff $leo;
    protected Service $cut;
    protected Service $beard;
    protected Service $colour;

    protected function makeSalon(string $tz = 'America/New_York', array $settings = [], string $currency = 'USD'): Organization
    {
        $this->org = Organization::create(['name' => 'Bella Studio', 'slug' => 'bella-'.uniqid(), 'billing_email' => 'owner@bella.test', 'currency' => $currency, 'brand_color' => '#42052d']);
        SalonSettings::withoutGlobalScopes()->create(['organization_id' => $this->org->id, 'timezone' => $tz] + $settings + SalonSettings::defaults());
        PlanSubscription::create(['organization_id' => $this->org->id, 'plan' => 'monthly', 'status' => 'trialing', 'trial_ends_at' => now()->addDays(14)]);
        Role::findOrCreate('owner', 'web');
        Role::findOrCreate('reception', 'web');
        Role::findOrCreate('staff', 'web');
        $this->owner = User::create(['organization_id' => $this->org->id, 'name' => 'Owner', 'email' => 'owner'.uniqid().'@bella.test', 'password' => 'secret-pass-1']);
        $this->owner->assignRole('owner');
        Tenant::set($this->org);

        $cat = ServiceCategory::create(['name' => 'Hair']);
        $this->cut = Service::create(['category_id' => $cat->id, 'name' => 'Haircut', 'duration_minutes' => 30, 'price_cents' => 3000]);
        $this->beard = Service::create(['category_id' => $cat->id, 'name' => 'Beard trim', 'duration_minutes' => 15, 'price_cents' => 1500]);
        $this->colour = Service::create(['category_id' => $cat->id, 'name' => 'Colour', 'duration_minutes' => 90, 'price_cents' => 10000]);
        $this->maya = Staff::create(['name' => 'Maya', 'color' => '#b05e45']);
        $this->leo = Staff::create(['name' => 'Leo', 'color' => '#2f6f8f']);
        $this->maya->services()->sync([$this->cut->id, $this->beard->id, $this->colour->id]);
        $this->leo->services()->sync([$this->cut->id, $this->beard->id]);

        return $this->org;
    }

    protected function makeUser(string $role, ?Staff $staff = null): User
    {
        $u = User::create(['organization_id' => $this->org->id, 'name' => ucfirst($role), 'email' => $role.uniqid().'@bella.test', 'password' => 'secret-pass-1']);
        $u->assignRole($role);
        if ($staff) {
            $staff->update(['user_id' => $u->id]);
        }

        return $u;
    }

    /** Connects a fake Stripe gateway and swaps the OnlinePayments service for one that never talks to the network. */
    protected function fakeGateway(): FakeOnlinePayments
    {
        PaymentGateway::withoutGlobalScopes()->create(['organization_id' => $this->org->id, 'provider' => 'stripe', 'status' => 'active', 'account_ref' => 'acct_test']);
        $fake = new FakeOnlinePayments;
        $this->app->instance(OnlinePayments::class, $fake);

        return $fake;
    }
}

class FakeGateway implements GatewayContract
{
    public bool $failRefund = false;

    public function key(): string
    {
        return 'stripe';
    }

    public function unsupportedCurrencyMessage(string $currency): ?string
    {
        return $this->supportsCurrency($currency) ? null : 'unsupported';
    }

    public function supportsCurrency(string $currency): bool
    {
        return in_array(strtoupper($currency), ['USD', 'EUR', 'GBP'], true);
    }

    public function createCheckout(OnlinePayment $payment, string $successUrl, string $cancelUrl): string
    {
        $payment->forceFill(['provider_ref' => 'cs_test_'.$payment->id])->save();

        return 'https://pay.example.test/checkout/'.$payment->return_token;
    }

    public function verify(OnlinePayment $payment): array
    {
        return ['status' => 'pending'];
    }

    public function refund(OnlinePayment $payment, int $amountCents, ?string $reason): OnlineRefund
    {
        if ($this->failRefund) {
            throw new \Axcore\CoreSaas\Exceptions\PaymentException('Gateway down');
        }

        return OnlineRefund::withoutGlobalScopes()->create(['online_payment_id' => $payment->id, 'organization_id' => $payment->organization_id, 'amount_cents' => $amountCents, 'provider_ref' => 're_test_'.uniqid(), 'status' => 'succeeded', 'reason' => $reason]);
    }
}

class FakeOnlinePayments extends OnlinePayments
{
    public FakeGateway $gw;

    public function __construct()
    {
        $this->gw = new FakeGateway;
    }

    public function gateway(Organization|int $org, string $provider): GatewayContract
    {
        return $this->gw;
    }
}
