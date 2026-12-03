<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('salon_settings', function (Blueprint $table) {
            $table->string('late_cancel_fee_basis', 8)->default('total')->after('late_cancel_fee_value'); // total|paid
            $table->string('payment_methods', 12)->default('both')->after('deposit_percent'); // cash_only|online_only|both
            $table->string('online_options', 16)->default('deposit_only')->after('payment_methods'); // deposit_only|full_only|deposit_or_full
        });

        // Keep what each salon had: no deposit used to mean "no online payment"; 100% meant "pay everything online".
        DB::table('salon_settings')->where('deposit_percent', '<=', 0)->update(['payment_methods' => 'cash_only', 'deposit_percent' => 30]);
        DB::table('salon_settings')->where('deposit_percent', '>=', 100)->update(['online_options' => 'full_only', 'deposit_percent' => 30]);
    }

    public function down(): void
    {
        Schema::table('salon_settings', function (Blueprint $table) {
            $table->dropColumn(['late_cancel_fee_basis', 'payment_methods', 'online_options']);
        });
    }
};
