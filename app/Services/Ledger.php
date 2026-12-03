<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Payment;
use App\Models\User;
use Axcore\CoreSaas\Models\LedgerAccount;
use Axcore\CoreSaas\Models\Transaction;
use Illuminate\Support\Facades\DB;

/** Records money movements: a `payments` row per movement plus the matching core ledger entry (credit = money in, debit = refund). */
class Ledger
{
    public const INCOME_ACCOUNT = 'Salon income';

    public static function record(Appointment $a, string $method, string $kind, int $cents, ?User $user = null, ?int $onlinePaymentId = null, ?string $reference = null, ?string $note = null): ?Payment
    {
        if ($cents <= 0) {
            return null;
        }
        if ($reference && ($dup = Payment::withoutGlobalScopes()->where('reference', $reference)->first())) {
            return $dup;
        }

        return DB::transaction(function () use ($a, $method, $kind, $cents, $user, $onlinePaymentId, $reference, $note) {
            $currency = $a->organization?->currency ?: 'USD';
            $payment = Payment::withoutGlobalScopes()->create([
                'organization_id' => $a->organization_id, 'appointment_id' => $a->id, 'method' => $method, 'kind' => $kind, 'amount_cents' => $cents,
                'currency' => $currency, 'online_payment_id' => $onlinePaymentId, 'reference' => $reference, 'note' => $note, 'paid_at' => now(), 'user_id' => $user?->id,
            ]);

            $account = LedgerAccount::firstOrCreate(['organization_id' => $a->organization_id, 'type' => 'income', 'name' => self::INCOME_ACCOUNT]);
            $tx = Transaction::create([
                'organization_id' => $a->organization_id, 'ledger_account_id' => $account->id, 'direction' => $kind === 'refund' ? 'debit' : 'credit',
                'amount_cents' => $cents, 'currency' => $currency, 'description' => ($kind === 'refund' ? 'Refund: ' : 'Appointment: ').$a->name,
                'reference_type' => Appointment::class, 'reference_id' => $a->id, 'occurred_on' => \App\Support\SalonTime::local(now(), $a->organization)->toDateString(),
            ]);
            $payment->update(['transaction_id' => $tx->id]);

            return $payment;
        });
    }

    /** deposit | balance | full for the next payment on this appointment. */
    public static function kindFor(Appointment $a, int $cents): string
    {
        $paid = $a->paidCents();
        if ($paid + $cents >= $a->total_cents && $paid === 0) {
            return 'full';
        }

        return $paid === 0 && $a->payment_mode === 'online' && $a->deposit_cents > 0 ? 'deposit' : 'balance';
    }
}
