<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * "0039 333 1234567" and "+39 333 1234567" are the same phone. Re-key existing rows that start with the
 * international dialling prefix "00". If the normalised key already belongs to another client in the same
 * salon, that client row is left alone (no data is merged or deleted automatically).
 */
return new class extends Migration
{
    public function up(): void
    {
        $fix = fn (string $k): string => ltrim(substr($k, 2), '0');

        DB::table('clients')->where('phone_key', 'like', '00%')->orderBy('id')->each(function ($c) use ($fix) {
            $new = $fix($c->phone_key);
            if ($new === '') {
                return;
            }
            $taken = DB::table('clients')->where('organization_id', $c->organization_id)->where('phone_key', $new)->where('id', '!=', $c->id)->exists();
            if (! $taken) {
                DB::table('clients')->where('id', $c->id)->update(['phone_key' => $new]);
            }
        });

        DB::table('appointments')->where('phone_key', 'like', '00%')->orderBy('id')->each(function ($a) use ($fix) {
            $new = $fix($a->phone_key);
            if ($new !== '') {
                DB::table('appointments')->where('id', $a->id)->update(['phone_key' => $new]);
            }
        });
    }

    public function down(): void
    {
        // Not reversible: the original prefix is not stored separately.
    }
};
