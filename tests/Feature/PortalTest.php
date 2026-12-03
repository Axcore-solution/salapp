<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Client;
use App\Models\SalonSettings;
use App\Services\Booking;
use Axcore\CoreSaas\Models\Expense;
use Axcore\CoreSaas\Models\Organization;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Support\MakesSalon;
use Tests\TestCase;

/** Pages, roles, tenant isolation, public flows, exports, calendar JSON. */
class PortalTest extends TestCase
{
    use MakesSalon, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-06-01 12:00:00', 'UTC'));
        $this->makeSalon('America/New_York');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function appt(\App\Models\Staff $staff, string $time = '10:00', string $phone = '+1 202 555 0114'): Appointment
    {
        return app(Booking::class)->create($this->org, ['service_ids' => [$this->cut->id], 'staff_id' => $staff->id, 'date' => '2026-06-08', 'time' => $time, 'name' => 'Client '.$time, 'phone' => $phone, 'payment_mode' => 'cash'], 'reception');
    }

    public function test_public_pages_render(): void
    {
        $this->get('/')->assertOk()->assertSee('Salapp')->assertSee('Request a demo');
        $this->get('/login')->assertOk();
        $this->get('/s/'.$this->org->slug)->assertOk()->assertSee('Bella Studio')->assertSee('Haircut')->assertSee('Beard trim');
        $this->get('/s/does-not-exist')->assertNotFound();
        $this->get('/a/'.str_repeat('x', 32))->assertNotFound();
        $this->get('/a/short')->assertNotFound();
    }

    public function test_public_page_does_not_leak_personal_data(): void
    {
        $this->appt($this->maya);
        $html = $this->get('/s/'.$this->org->slug)->assertOk()->getContent();
        $this->assertStringNotContainsString('Client 10:00', $html);
        $this->assertStringNotContainsString('555 0114', $html);
        $this->assertStringNotContainsString($this->owner->email, $html);
    }

    public function test_public_slots_endpoint_validates_and_returns_times(): void
    {
        $url = '/s/'.$this->org->slug.'/slots';
        $this->getJson($url)->assertStatus(422);
        $this->getJson($url.'?services[]='.$this->cut->id.'&staff=any&date=2026-06-08')->assertOk()->assertJsonPath('slots.0.time', '09:00')->assertJsonPath('slots.0.label', '9:00 AM');
        $this->getJson($url.'?services[]='.$this->cut->id.'&staff=zzz&date=2026-06-08')->assertStatus(422);
        $this->getJson($url.'?services[]=9999&staff=any&date=2026-06-08')->assertOk()->assertJson(['slots' => []]);
        $this->getJson($url.'?services[]='.$this->cut->id.'&staff=any&date=2020-01-01')->assertOk()->assertJson(['slots' => []]);
    }

    public function test_public_cash_booking_flow_and_confirmation_page(): void
    {
        $r = $this->post('/s/'.$this->org->slug.'/book', ['services' => [$this->cut->id, $this->beard->id], 'staff' => 'any', 'date' => '2026-06-08', 'time' => '11:00', 'name' => 'Sofia', 'phone' => '+1 202 555 0114', 'email' => 'sofia@example.test', 'payment_mode' => 'cash']);
        $a = Appointment::withoutGlobalScopes()->firstOrFail();
        $r->assertRedirect('/a/'.$a->token);
        $this->assertSame('confirmed', $a->status);
        $this->get('/a/'.$a->token)->assertOk()->assertSee('You are booked in')->assertSee('Haircut, Beard trim')->assertSee('$45.00')->assertSee('calendar.ics');
        $this->get('/a/'.$a->token.'/calendar.ics')->assertOk()->assertHeader('Content-Type', 'text/calendar; charset=UTF-8')->assertSee('BEGIN:VEVENT', false)->assertSee('DTSTART:20260608T150000Z', false);
    }

    public function test_public_booking_validates_input_and_honeypot(): void
    {
        $base = ['services' => [$this->cut->id], 'staff' => 'any', 'date' => '2026-06-08', 'time' => '11:00', 'name' => 'S', 'phone' => '+1 202 555 0114', 'payment_mode' => 'cash'];
        $this->post('/s/'.$this->org->slug.'/book', ['phone' => 'abc'] + $base)->assertSessionHasErrors('phone');
        $this->post('/s/'.$this->org->slug.'/book', ['email' => 'nope'] + $base)->assertSessionHasErrors('email');
        $this->post('/s/'.$this->org->slug.'/book', ['website' => 'http://spam'] + $base)->assertSessionHasErrors('website');
        $this->post('/s/'.$this->org->slug.'/book', ['services' => []] + $base)->assertSessionHasErrors('services');
        $this->post('/s/'.$this->org->slug.'/book', ['time' => '03:00'] + $base)->assertSessionHasErrors('time');
        $this->assertSame(0, Appointment::withoutGlobalScopes()->count());
    }

    public function test_guests_are_sent_to_login(): void
    {
        foreach (['/dashboard', '/calendar', '/appointments', '/clients', '/settings', '/accounting', '/services', '/staff'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
        $this->getJson('/calendar/events?from=2026-06-01&to=2026-06-07')->assertUnauthorized();
    }

    public function test_owner_can_open_every_portal_page(): void
    {
        $a = $this->appt($this->maya);
        $this->actingAs($this->owner);
        foreach (['/dashboard', '/calendar', '/appointments', '/appointments/create', '/appointments/'.$a->id, '/clients', '/clients/'.$a->client_id, '/clients/'.$a->client_id.'/edit', '/payments',
            '/services', '/services/create', '/services/'.$this->cut->id.'/edit', '/staff', '/staff/create', '/staff/'.$this->maya->id.'/edit', '/team', '/accounting', '/accounting/report', '/settings', '/billing'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_reception_cannot_open_owner_pages(): void
    {
        $this->actingAs($this->makeUser('reception'));
        foreach (['/accounting', '/accounting/report', '/settings', '/billing', '/services', '/staff', '/team'] as $url) {
            $this->get($url)->assertForbidden();
        }
        foreach (['/dashboard', '/calendar', '/appointments', '/clients', '/payments'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/export/ledger?format=csv')->assertForbidden();
        $this->get('/export/summary?format=csv')->assertForbidden();
        $this->get('/export/appointments?format=csv')->assertOk();
    }

    public function test_staff_only_sees_own_appointments(): void
    {
        $mine = $this->appt($this->maya, '10:00', '+1 202 555 0001');
        $theirs = $this->appt($this->leo, '10:00', '+1 202 555 0002');
        $this->actingAs($this->makeUser('staff', $this->maya));

        $this->get('/appointments/'.$mine->id)->assertOk();
        $this->get('/appointments/'.$theirs->id)->assertForbidden();
        $this->post('/appointments/'.$theirs->id.'/check-in')->assertForbidden();
        $this->post('/appointments/'.$theirs->id.'/payments', ['amount' => '5', 'method' => 'cash'])->assertForbidden();
        $this->get('/appointments')->assertOk()->assertSee('Client 10:00')->assertDontSee('555 0002');

        $json = $this->getJson('/calendar/events?from=2026-06-08&to=2026-06-08')->assertOk()->json();
        $this->assertCount(1, $json['events']);
        $this->assertSame($mine->id, $json['events'][0]['id']);
        $this->assertCount(1, $json['staff']);

        foreach (['/clients', '/payments', '/accounting', '/settings', '/billing', '/services', '/staff'] as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->get('/export/appointments?format=csv')->assertForbidden();
        $this->postJson('/appointments/'.$theirs->id.'/reschedule', ['date' => '2026-06-08', 'time' => '12:00'])->assertForbidden();
    }

    public function test_tenant_isolation_in_the_portal(): void
    {
        $a = $this->appt($this->maya);
        $other = Organization::create(['name' => 'Other Salon', 'slug' => 'other-salon', 'currency' => 'USD']);
        SalonSettings::withoutGlobalScopes()->create(['organization_id' => $other->id] + SalonSettings::defaults());
        \Axcore\CoreSaas\Models\PlanSubscription::create(['organization_id' => $other->id, 'plan' => 'monthly', 'status' => 'trialing', 'trial_ends_at' => now()->addDays(5)]);
        $stranger = \App\Models\User::create(['organization_id' => $other->id, 'name' => 'Stranger', 'email' => 's@other.test', 'password' => 'secret-pass-1']);
        $stranger->assignRole('owner');

        $this->actingAs($stranger);
        \Axcore\CoreSaas\Support\Tenant::set(null);
        $this->get('/appointments/'.$a->id)->assertNotFound();
        $this->get('/clients/'.$a->client_id)->assertNotFound();
        $this->get('/services/'.$this->cut->id.'/edit')->assertNotFound();
        $this->get('/staff/'.$this->maya->id.'/edit')->assertNotFound();
        $this->post('/appointments/'.$a->id.'/cancel')->assertNotFound();
        $this->postJson('/appointments/'.$a->id.'/reschedule', ['date' => '2026-06-08', 'time' => '12:00'])->assertNotFound();
        $this->getJson('/calendar/events?from=2026-06-08&to=2026-06-08')->assertOk()->assertJson(['events' => []]);
    }

    public function test_calendar_events_json_has_everything_the_tooltip_needs(): void
    {
        \App\Models\SalonSettings::for($this->org)->update(['deposit_percent' => 30]);
        $a = $this->appt($this->maya);
        $a->update(['payment_mode' => 'online', 'deposit_cents' => 900, 'notes' => 'Prefers quiet']);
        \App\Services\Ledger::record($a, 'online', 'deposit', 900, null, 1, 'x-1');
        $this->actingAs($this->owner);
        $e = $this->getJson('/calendar/events?from=2026-06-08&to=2026-06-14')->assertOk()->json('events.0');
        $this->assertSame('Client 10:00', $e['client']);
        $this->assertSame('+1 202 555 0114', $e['phone']);
        $this->assertSame(['Haircut'], $e['services']);
        $this->assertSame('Maya', $e['staff']);
        $this->assertSame('2026-06-08T10:00', $e['start']);
        $this->assertSame('2026-06-08T10:30', $e['end']);
        $this->assertSame('10:00 AM – 10:30 AM', $e['timeLabel']);
        $this->assertSame('30 min', $e['duration']);
        $this->assertSame('$30.00', $e['total']);
        $this->assertSame('$9.00', $e['paid']);
        $this->assertSame('$21.00', $e['balance']);
        $this->assertSame('Online', $e['mode']);
        $this->assertSame('$9.00', $e['deposit']['amount']);
        $this->assertSame(30, $e['deposit']['percent']);
        $this->assertTrue($e['deposit']['paid']);
        $this->assertSame('Confirmed', $e['statusLabel']);
        $this->assertSame('Prefers quiet', $e['notes']);
        $this->getJson('/calendar/events?from=2026-06-08&to=2026-12-31')->assertStatus(422);
        $this->getJson('/calendar/events')->assertStatus(422);
    }

    public function test_reschedule_revalidates_availability(): void
    {
        $a = $this->appt($this->maya, '10:00', '+1 202 555 0001');
        $b = $this->appt($this->maya, '11:00', '+1 202 555 0002');
        $this->actingAs($this->owner);
        $this->postJson('/appointments/'.$b->id.'/reschedule', ['date' => '2026-06-08', 'time' => '10:15'])->assertStatus(409);
        $this->assertSame('11:00', $b->fresh()->localStart()->format('H:i'));
        $this->postJson('/appointments/'.$b->id.'/reschedule', ['date' => '2026-06-08', 'time' => '14:00', 'staff_id' => $this->leo->id])->assertOk()->assertJson(['ok' => true]);
        $b = $b->fresh();
        $this->assertSame('14:00', $b->localStart()->format('H:i'));
        $this->assertSame($this->leo->id, $b->staff_id);
        $this->assertSame(30, $b->durationMinutes());
    }

    public function test_status_actions_and_payment_screen(): void
    {
        $a = $this->appt($this->maya);
        $this->actingAs($this->owner);
        $this->post('/appointments/'.$a->id.'/check-in')->assertRedirect();
        $this->assertSame('checked_in', $a->fresh()->status);
        $this->post('/appointments/'.$a->id.'/payments', ['amount' => '99', 'method' => 'cash'])->assertSessionHasErrors('amount');
        $this->post('/appointments/'.$a->id.'/payments', ['amount' => '10', 'method' => 'card'])->assertRedirect();
        $this->post('/appointments/'.$a->id.'/complete', ['amount' => '20', 'method' => 'cash'])->assertRedirect();
        $a = $a->fresh()->load('payments');
        $this->assertSame('completed', $a->status);
        $this->assertSame(3000, $a->paidCents());
        $this->assertSame(0, $a->balanceCents());
        $this->assertSame(['balance', 'balance'], $a->payments->pluck('kind')->all());
        $this->get('/appointments/'.$a->id.'/invoice')->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->get('/payments/'.$a->payments->first()->id.'/receipt')->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->post('/appointments/'.$a->id.'/check-in')->assertStatus(422);
    }

    public function test_exports_csv_with_bom_and_formula_guard(): void
    {
        $a = Client::create(['name' => '=HYPERLINK("http://evil")', 'phone' => '+1 202 555 0100', 'phone_key' => '12025550100']);
        $this->actingAs($this->owner);
        $r = $this->get('/export/clients?format=csv')->assertOk();
        $csv = $r->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        Expense::create(['organization_id' => $this->org->id, 'category' => 'rent', 'description' => '+SUM(1)', 'amount_cents' => 5000, 'currency' => 'USD', 'spent_on' => '2026-06-01']);
        foreach (['clients', 'appointments', 'payments', 'services', 'staff', 'ledger', 'expenses', 'summary'] as $ds) {
            $this->get('/export/'.$ds.'?format=csv&period=all')->assertOk();
            $this->get('/export/'.$ds.'?format=print&period=all')->assertOk();
        }
        $this->get('/export/summary?format=pdf&period=all')->assertOk()->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_settings_update_and_validation(): void
    {
        $this->actingAs($this->owner);
        $payload = ['name' => 'Bella Studio', 'slug' => 'bella-new', 'locale' => 'en_GB', 'currency' => 'GBP', 'timezone' => 'Europe/London', 'slot_step' => 30, 'lead_hours' => 3, 'max_days' => 90, 'buffer_minutes' => 10,
            'deposit_percent' => 25, 'refund_window_hours' => 48, 'late_cancel_fee_type' => 'fixed', 'late_cancel_fee_amount' => '7.50', 'refunds_enabled' => 1, 'public_enabled' => 1, 'no_show_keeps_deposit' => 1];
        $this->put('/settings', $payload)->assertRedirect('/settings');
        $s = SalonSettings::for($this->org->fresh());
        $this->assertSame('Europe/London', $s->timezone);
        $this->assertSame(750, $s->late_cancel_fee_value);
        $this->assertSame(25, $s->deposit_percent);
        $this->assertSame('bella-new', $this->org->fresh()->slug);
        $this->put('/settings', ['slug' => 'Bad Slug!'] + $payload)->assertSessionHasErrors('slug');
        $this->put('/settings', ['timezone' => 'Mars/Base'] + $payload)->assertSessionHasErrors('timezone');
        $this->put('/settings', ['deposit_percent' => 150] + $payload)->assertSessionHasErrors('deposit_percent');
    }

    public function test_create_salon_command_with_demo_data(): void
    {
        $this->artisan('salapp:create-salon', ['name' => 'Demo Cuts', 'email' => 'demo@cuts.test', '--password' => 'Passw0rd!x', '--timezone' => 'Europe/Rome', '--demo' => true])->assertSuccessful();
        $org = Organization::where('slug', 'demo-cuts')->firstOrFail();
        $this->assertSame('salapp', config('core-saas.product'));
        $this->assertSame('Europe/Rome', SalonSettings::for($org)->timezone);
        $this->assertGreaterThan(5, \App\Models\Service::withoutGlobalScopes()->where('organization_id', $org->id)->count());
        $this->assertGreaterThan(3, \App\Models\Staff::withoutGlobalScopes()->where('organization_id', $org->id)->count());
        $this->assertGreaterThan(5, Appointment::withoutGlobalScopes()->where('organization_id', $org->id)->count());
        $this->assertTrue(\App\Models\User::where('email', 'demo@cuts.test')->first()->hasRole('owner'));
        $this->artisan('salapp:create-salon', ['name' => 'Demo Cuts', 'email' => 'demo@cuts.test'])->assertFailed();
    }

    public function test_reminder_command_emails_confirmed_appointments_once(): void
    {
        \Illuminate\Support\Facades\Mail::fake();
        $a = app(Booking::class)->create($this->org, ['service_ids' => [$this->cut->id], 'staff_id' => $this->maya->id, 'date' => '2026-06-02', 'time' => '07:00', 'name' => 'Sofia', 'phone' => '+1 202 555 0114', 'email' => 'sofia@example.test', 'payment_mode' => 'cash'], 'reception');
        $this->artisan('salapp:send-reminders')->expectsOutputToContain('Sent 1')->assertSuccessful();
        $this->assertNotNull($a->fresh()->reminded_at);
        $this->artisan('salapp:send-reminders')->expectsOutputToContain('Sent 0');
    }

    public function test_license_metrics_callback_reports_salon_numbers(): void
    {
        $this->appt($this->maya);
        $metrics = (new \ReflectionClass(\Axcore\CoreSaas\Services\LicenseReporter::class))->getProperty('metricsResolver');
        $metrics->setAccessible(true);
        $cb = $metrics->getValue();
        $this->assertNotNull($cb);
        $m = $cb($this->org);
        foreach (['clients', 'appointments', 'appointments_30d', 'services', 'staff', 'payments', 'revenue'] as $k) {
            $this->assertArrayHasKey($k, $m);
        }
        $this->assertSame(1, $m['appointments']);
        $this->assertSame(3, $m['services']);
    }
}
