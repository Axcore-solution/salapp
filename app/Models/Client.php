<?php

namespace App\Models;

use Axcore\CoreSaas\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Client extends Model
{
    use BelongsToOrganization;

    protected $fillable = ['organization_id', 'client_no', 'name', 'phone_key', 'phone', 'email', 'notes', 'allergies', 'preferences'];

    protected static function booted(): void
    {
        static::creating(function (Client $c) {
            $c->client_no = $c->client_no ?: (int) DB::table('clients')->where('organization_id', $c->organization_id)->lockForUpdate()->max('client_no') + 1;
        });
    }

    /**
     * Digits only, with the international dialling prefix "00" dropped so that
     * "0039 333 1234567" and "+39 333 1234567" are the same client.
     */
    public static function phoneKey(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        return str_starts_with($digits, '00') ? ltrim(substr($digits, 2), '0') : $digits;
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class)->orderByDesc('starts_at');
    }

    public function code(): string
    {
        return 'C-'.str_pad((string) $this->client_no, 5, '0', STR_PAD_LEFT);
    }

    /** Same phone number = same client. The first name used is kept; email is filled in when missing. */
    public static function findOrCreateFor(string $name, string $phone, ?string $email): self
    {
        $key = self::phoneKey($phone);
        $client = static::where('phone_key', $key)->first();

        if ($client) {
            if ($email && ! $client->email) {
                $client->update(['email' => $email]);
            }

            return $client;
        }

        return static::create(['name' => $name, 'phone' => $phone, 'phone_key' => $key, 'email' => $email]);
    }
}
