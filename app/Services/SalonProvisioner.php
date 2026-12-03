<?php

namespace App\Services;

use App\Models\SalonSettings;
use App\Models\Staff;
use App\Models\User;
use App\Support\DemoData;
use Axcore\CoreSaas\Models\Organization;
use Axcore\CoreSaas\Models\PlanSubscription;
use Axcore\CoreSaas\Support\Currencies;
use Axcore\CoreSaas\Support\Locales;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

/**
 * Creates a salon (organization + settings + owner login + owner staff profile + trial subscription) in ONE transaction.
 * Shared by the public self-serve signup and the admin command `salapp:create-salon`.
 */
class SalonProvisioner
{
    public const TRIAL_DAYS = 14;

    /** Country -> timezone, used only when the browser did not tell us its timezone. */
    private const COUNTRY_TZ = [
        'PK' => 'Asia/Karachi', 'IN' => 'Asia/Kolkata', 'GB' => 'Europe/London', 'IE' => 'Europe/Dublin', 'IT' => 'Europe/Rome', 'DE' => 'Europe/Berlin',
        'AT' => 'Europe/Vienna', 'CH' => 'Europe/Zurich', 'FR' => 'Europe/Paris', 'ES' => 'Europe/Madrid', 'PT' => 'Europe/Lisbon', 'NL' => 'Europe/Amsterdam',
        'BE' => 'Europe/Brussels', 'GR' => 'Europe/Athens', 'TR' => 'Europe/Istanbul', 'AE' => 'Asia/Dubai', 'SA' => 'Asia/Riyadh', 'BR' => 'America/Sao_Paulo',
        'US' => 'America/New_York', 'CA' => 'America/Toronto', 'AU' => 'Australia/Sydney', 'BD' => 'Asia/Dhaka',
    ];

    public static function timezoneFor(?string $country): string
    {
        return self::COUNTRY_TZ[strtoupper((string) $country)] ?? 'UTC';
    }

    public static function validTimezone(?string $tz): bool
    {
        return is_string($tz) && $tz !== '' && in_array($tz, \DateTimeZone::listIdentifiers(), true);
    }

    /** First free slug for a salon name (name, name-2, name-3 ...). */
    public static function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'salon';
        $slug = $base;
        for ($i = 2; Organization::where('slug', $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }

    public static function emailTaken(string $email): bool
    {
        return User::whereRaw('lower(email) = ?', [mb_strtolower($email)])->exists();
    }

    /**
     * @param  array{name:string, owner_name:string, email:string, password:string, timezone?:string, currency?:string, locale?:?string, phone?:?string, trial_days?:int, staff?:bool, demo?:bool}  $d
     * @return array{org: Organization, user: User}
     */
    public function create(array $d): array
    {
        return DB::transaction(function () use ($d) {
            $tz = self::validTimezone($d['timezone'] ?? null) ? $d['timezone'] : 'UTC';
            $currency = Currencies::normalize($d['currency'] ?? 'USD');
            $locale = Locales::valid($d['locale'] ?? null) ? $d['locale'] : null;

            $org = Organization::create([
                'name' => $d['name'], 'slug' => self::uniqueSlug($d['name']), 'billing_email' => $d['email'], 'currency' => $currency,
                'brand_color' => '#42052d', 'locale' => $locale, 'phone' => $d['phone'] ?? null,
            ]);
            SalonSettings::withoutGlobalScopes()->create(['organization_id' => $org->id, 'timezone' => $tz] + SalonSettings::defaults());
            PlanSubscription::create([
                'organization_id' => $org->id, 'plan' => 'monthly', 'status' => 'trialing',
                'trial_ends_at' => now()->addDays($d['trial_days'] ?? self::TRIAL_DAYS),
            ]);

            $user = User::create(['organization_id' => $org->id, 'name' => $d['owner_name'], 'email' => $d['email'], 'password' => $d['password']]);
            $user->assignRole(Role::findOrCreate('owner', 'web'));
            Role::findOrCreate('staff', 'web');
            Role::findOrCreate('reception', 'web');

            if (($d['staff'] ?? true) || ($d['demo'] ?? false)) {
                Staff::withoutGlobalScopes()->create(['organization_id' => $org->id, 'user_id' => $user->id, 'name' => $d['owner_name'], 'title' => 'Owner', 'color' => '#7a1f56']);
            }
            if ($d['demo'] ?? false) {
                DemoData::seed($org, $user);
            }

            return ['org' => $org, 'user' => $user];
        });
    }
}
