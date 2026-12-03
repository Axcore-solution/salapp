<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\SalonProvisioner;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/** Admin onboarding of a salon (customers can also sign up themselves at /signup). Uses the same SalonProvisioner as the signup. */
class CreateSalon extends Command
{
    protected $signature = 'salapp:create-salon {name : Salon name} {email : Owner email} {--trial-days=14} {--password=} {--timezone=UTC} {--currency=USD} {--staff : Also create a staff profile (with a login) for the owner} {--demo : Add a sample menu, staff and a few appointments}';

    protected $description = 'Create a salon organization and its owner login';

    public function handle(SalonProvisioner $provisioner): int
    {
        $name = $this->argument('name');
        $email = $this->argument('email');

        if (SalonProvisioner::emailTaken($email)) {
            $this->error("A user with email {$email} already exists.");

            return self::FAILURE;
        }
        $tz = (string) $this->option('timezone');
        if (! SalonProvisioner::validTimezone($tz)) {
            $this->error("Unknown timezone {$tz}.");

            return self::FAILURE;
        }

        $password = $this->option('password') ?: Str::password(12, symbols: false);
        ['org' => $org] = $provisioner->create([
            'name' => $name, 'owner_name' => $name.' Owner', 'email' => $email, 'password' => $password, 'timezone' => $tz,
            'currency' => strtoupper((string) $this->option('currency')), 'trial_days' => (int) $this->option('trial-days'),
            'staff' => (bool) ($this->option('staff') || $this->option('demo')), 'demo' => (bool) $this->option('demo'),
        ]);

        $this->info("Salon '{$name}' created (id {$org->id}, public page /s/{$org->slug}). Login: {$email}  Password: {$password}");

        return self::SUCCESS;
    }
}
