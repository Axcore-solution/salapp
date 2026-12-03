<?php

namespace App\Console\Commands;

use App\Models\SalonSettings;
use App\Models\Staff;
use App\Models\User;
use App\Support\DemoData;
use Axcore\CoreSaas\Models\Organization;
use Axcore\CoreSaas\Models\PlanSubscription;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

/** Onboards a salon after a demo (there is no public self-serve signup). */
class CreateSalon extends Command
{
    protected $signature = 'salapp:create-salon {name : Salon name} {email : Owner email} {--trial-days=14} {--password=} {--timezone=UTC} {--currency=USD} {--staff : Also create a staff profile (with a login) for the owner} {--demo : Add a sample menu, staff and a few appointments}';

    protected $description = 'Create a salon organization and its owner login';

    public function handle(): int
    {
        $name = $this->argument('name');
        $email = $this->argument('email');

        if (User::where('email', $email)->exists()) {
            $this->error("A user with email {$email} already exists.");

            return self::FAILURE;
        }
        $tz = (string) $this->option('timezone');
        if (! in_array($tz, \DateTimeZone::listIdentifiers(), true)) {
            $this->error("Unknown timezone {$tz}.");

            return self::FAILURE;
        }

        $base = Str::slug($name) ?: 'salon';
        $slug = $base;
        for ($i = 2; Organization::where('slug', $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        $org = Organization::create(['name' => $name, 'slug' => $slug, 'billing_email' => $email, 'currency' => strtoupper((string) $this->option('currency')), 'brand_color' => '#42052d']);
        SalonSettings::withoutGlobalScopes()->create(['organization_id' => $org->id, 'timezone' => $tz] + SalonSettings::defaults());
        PlanSubscription::create(['organization_id' => $org->id, 'plan' => 'monthly', 'status' => 'trialing', 'trial_ends_at' => now()->addDays((int) $this->option('trial-days'))]);

        $password = $this->option('password') ?: Str::password(12, symbols: false);
        $user = User::create(['organization_id' => $org->id, 'name' => $name.' Owner', 'email' => $email, 'password' => $password]);
        $user->assignRole(Role::findOrCreate('owner', 'web'));
        Role::findOrCreate('staff', 'web');
        Role::findOrCreate('reception', 'web');

        if ($this->option('staff') || $this->option('demo')) {
            Staff::withoutGlobalScopes()->create(['organization_id' => $org->id, 'user_id' => $user->id, 'name' => $name.' Owner', 'title' => 'Owner', 'color' => '#7a1f56']);
        }
        if ($this->option('demo')) {
            DemoData::seed($org, $user);
        }

        $this->info("Salon '{$name}' created (id {$org->id}, public page /s/{$slug}). Login: {$email}  Password: {$password}");

        return self::SUCCESS;
    }
}
