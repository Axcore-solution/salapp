<?php

namespace App\Support;

use App\Models\Appointment;
use App\Models\AppointmentService;
use App\Models\Client;
use App\Models\SalonSettings;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Staff;
use App\Models\User;
use App\Services\Ledger;
use Axcore\CoreSaas\Models\Expense;
use Axcore\CoreSaas\Models\Organization;
use Axcore\CoreSaas\Support\Tenant;

/** Sample menu, team and a week of appointments for demos and screenshots (salapp:create-salon --demo). */
final class DemoData
{
    public static function seed(Organization $org, ?User $owner = null): void
    {
        $prev = Tenant::current();
        Tenant::set($org);
        SalonSettings::for($org)->update(['deposit_percent' => 30, 'refund_policy_text' => 'Free cancellation up to 24 hours before your appointment. Later cancellations keep a 50% fee.', 'late_cancel_fee_type' => 'percent', 'late_cancel_fee_value' => 50]);

        $menu = ['Hair' => [["Women's haircut", 60, 5500], ["Men's haircut", 30, 3000], ['Blow-dry', 30, 3500], ['Colour & tone', 120, 12000]],
            'Beard' => [['Beard trim', 20, 1800], ['Hot towel shave', 30, 2800]],
            'Nails' => [['Manicure', 45, 3500], ['Pedicure', 60, 4500], ['Gel polish', 45, 4000]]];
        $svc = [];
        foreach (array_keys($menu) as $i => $cat) {
            $c = ServiceCategory::create(['name' => $cat, 'sort' => $i]);
            foreach ($menu[$cat] as $j => [$n, $min, $cents]) {
                $svc[$n] = Service::create(['category_id' => $c->id, 'name' => $n, 'duration_minutes' => $min, 'price_cents' => $cents, 'sort' => $j, 'description' => null]);
            }
        }

        $team = Staff::where('organization_id', $org->id)->get()->all();
        $maya = Staff::create(['name' => 'Maya Rossi', 'title' => 'Senior stylist', 'color' => '#b05e45', 'bio' => '10 years of cutting, colour and bridal styling.', 'sort' => 1]);
        $leo = Staff::create(['name' => 'Leo Bianchi', 'title' => 'Barber', 'color' => '#2f6f8f', 'bio' => 'Classic cuts, fades and hot towel shaves.', 'sort' => 2]);
        $nina = Staff::create(['name' => 'Nina Park', 'title' => 'Nail artist', 'color' => '#3d8a5f', 'sort' => 3]);
        foreach ($team as $s) {
            $s->services()->sync(collect($svc)->pluck('id'));
        }
        $maya->services()->sync(collect(['Hair', 'Nails'])->flatMap(fn ($k) => collect($menu[$k])->map(fn ($r) => $svc[$r[0]]->id)));
        $leo->services()->sync(collect([["Men's haircut"], ['Beard trim'], ['Hot towel shave']])->flatten()->map(fn ($n) => $svc[$n]->id));
        $nina->services()->sync(collect($menu['Nails'])->map(fn ($r) => $svc[$r[0]]->id));
        $owner = $team[0] ?? $maya;

        $people = [['Sofia Martin', '+1 202 555 0114'], ['James Carter', '+1 202 555 0178'], ['Aisha Khan', '+1 202 555 0143'], ['Tom Becker', '+1 202 555 0191'], ['Elena Garcia', '+1 202 555 0127'], ['Noah Wilson', '+1 202 555 0165']];
        $make = function (Staff $st, int $dayOffset, string $time, array $names, int $p, string $status, string $mode = 'cash', int $paidPct = 0, ?string $note = null) use ($org, $svc, $people) {
            $date = SalonTime::today($org)->addDays($dayOffset)->toDateString();
            $start = SalonTime::toUtc($date, $time, $org);
            $lines = collect($names)->map(fn ($n) => $svc[$n]);
            $total = $lines->sum('price_cents');
            $end = $start->copy()->addMinutes($lines->sum('duration_minutes'));
            [$name, $phone] = $people[$p];
            $client = Client::findOrCreateFor($name, $phone, strtolower(explode(' ', $name)[0]).'@example.test');
            $a = Appointment::create([
                'organization_id' => $org->id, 'staff_id' => $st->id, 'client_id' => $client->id, 'name' => $name, 'phone' => $phone, 'email' => $client->email, 'notes' => $note,
                'starts_at' => $start, 'ends_at' => $end, 'status' => $status, 'payment_mode' => $mode, 'source' => 'online', 'total_cents' => $total,
                'deposit_cents' => $mode === 'online' ? (int) round($total * .3) : 0, 'completed_at' => $status === 'completed' ? $end : null, 'checked_in_at' => in_array($status, ['checked_in', 'completed']) ? $start : null,
            ]);
            foreach ($lines->values() as $i => $l) {
                AppointmentService::create(['appointment_id' => $a->id, 'service_id' => $l->id, 'name' => $l->name, 'duration_minutes' => $l->duration_minutes, 'price_cents' => $l->price_cents, 'sort' => $i]);
            }
            if ($mode === 'online' && $a->deposit_cents > 0) {
                Ledger::record($a, 'online', 'deposit', $a->deposit_cents, null, null, 'demo-dep-'.$a->id, 'Demo');
            }
            if ($paidPct > 0) {
                $rest = (int) round($total * $paidPct / 100) - $a->deposit_cents;
                if ($rest > 0) {
                    Ledger::record($a->fresh(), $mode === 'online' ? 'card' : 'cash', 'balance', $rest, null, null, 'demo-bal-'.$a->id, 'Demo');
                }
            }

            return $a;
        };

        $make($maya, 0, '09:30', ["Women's haircut"], 0, 'completed', 'cash', 100);
        $make($maya, 0, '11:00', ['Colour & tone'], 4, 'checked_in', 'online');
        $make($leo, 0, '10:00', ["Men's haircut", 'Beard trim'], 1, 'confirmed', 'cash', 0, 'Prefers a number 2 on the sides');
        $make($leo, 0, '14:30', ['Hot towel shave'], 3, 'confirmed', 'online');
        $make($nina, 0, '13:00', ['Manicure', 'Gel polish'], 2, 'confirmed', 'cash');
        $make($maya, 1, '10:00', ['Blow-dry'], 2, 'confirmed', 'online');
        $make($leo, 1, '16:00', ["Men's haircut"], 5, 'confirmed', 'cash');
        $make($nina, 2, '11:30', ['Pedicure'], 0, 'confirmed', 'online');
        $make($maya, -1, '15:00', ["Women's haircut", 'Blow-dry'], 4, 'completed', 'online', 100);
        $make($leo, -2, '12:00', ['Beard trim'], 1, 'completed', 'cash', 100);
        $make($nina, -3, '10:30', ['Manicure'], 0, 'no_show', 'online');
        $make($maya, -4, '09:00', ['Colour & tone'], 2, 'cancelled', 'cash');
        foreach ([['rent', 'Studio rent', 120000, -5], ['supplies', 'Colour and care products', 38500, -9]] as [$cat, $desc, $cents, $d]) {
            Expense::create(['organization_id' => $org->id, 'category' => $cat, 'description' => $desc, 'amount_cents' => $cents, 'currency' => $org->currency, 'spent_on' => now()->addDays($d)->toDateString()]);
        }

        Tenant::set($prev);
    }
}
