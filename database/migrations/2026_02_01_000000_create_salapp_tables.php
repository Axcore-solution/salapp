<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('organization_id')->nullable()->after('id')->constrained()->nullOnDelete();
        });

        Schema::create('demo_requests', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('salon_name');
            $table->string('email');
            $table->string('phone', 40)->nullable();
            $table->text('message')->nullable();
            $table->timestamp('contacted_at')->nullable();
            $table->timestamps();
        });

        // One row per salon: salon-level rules (kept out of the shared organizations table).
        Schema::create('salon_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('timezone', 64)->default('UTC');
            $table->unsignedSmallInteger('slot_step')->default(15);
            $table->unsignedSmallInteger('lead_hours')->default(2);
            $table->unsignedSmallInteger('max_days')->default(60);
            $table->unsignedSmallInteger('buffer_minutes')->default(0);
            $table->unsignedTinyInteger('deposit_percent')->default(0);
            $table->boolean('public_enabled')->default(true);
            $table->boolean('refunds_enabled')->default(true);
            $table->unsignedSmallInteger('refund_window_hours')->default(24);
            $table->string('late_cancel_fee_type', 10)->default('none'); // none|percent|fixed
            $table->unsignedInteger('late_cancel_fee_value')->default(0); // percent (0-100) or cents
            $table->boolean('no_show_keeps_deposit')->default(true);
            $table->text('refund_policy_text')->nullable();
            $table->string('notify_email')->nullable();
            $table->timestamps();
        });

        Schema::create('service_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('service_categories')->nullOnDelete();
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('duration_minutes')->default(30);
            $table->unsignedInteger('price_cents')->default(0);
            $table->boolean('active')->default(true);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('staff', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('name', 120);
            $table->string('title', 120)->nullable();
            $table->text('bio')->nullable();
            $table->string('photo_path')->nullable();
            $table->string('color', 7)->default('#7a1f56');
            $table->json('working_hours')->nullable();
            $table->string('calendar_token', 40)->unique();
            $table->boolean('active')->default(true);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('service_staff', function (Blueprint $table) {
            $table->id();
            $table->foreignId('staff_id')->constrained('staff')->cascadeOnDelete();
            $table->foreignId('service_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('price_cents')->nullable(); // optional per-staff price override
            $table->unique(['staff_id', 'service_id']);
        });

        Schema::create('staff_time_off', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('staff_id')->constrained('staff')->cascadeOnDelete();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('note', 160)->nullable();
            $table->timestamps();
        });

        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('client_no');
            $table->string('name', 120);
            $table->string('phone_key', 30); // digits only: same phone = same client
            $table->string('phone', 40);
            $table->string('email')->nullable();
            $table->text('notes')->nullable();
            $table->text('allergies')->nullable();
            $table->text('preferences')->nullable();
            $table->timestamps();
            $table->unique(['organization_id', 'phone_key']);
            $table->unique(['organization_id', 'client_no']);
        });

        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('staff_id')->constrained('staff')->cascadeOnDelete();
            $table->foreignId('client_id')->nullable()->constrained()->nullOnDelete();
            $table->string('token', 40)->unique();
            $table->string('name', 120);
            $table->string('phone', 40);
            $table->string('phone_key', 30);
            $table->string('email')->nullable();
            $table->text('notes')->nullable();
            $table->dateTime('starts_at'); // UTC
            $table->dateTime('ends_at');   // UTC
            $table->string('status', 16)->default('confirmed'); // pending_payment|confirmed|checked_in|completed|cancelled|no_show|expired
            $table->string('payment_mode', 8)->default('cash'); // cash|online
            $table->string('source', 12)->default('online'); // online|reception
            $table->string('locale', 8)->nullable();
            $table->unsignedInteger('total_cents')->default(0);
            $table->unsignedInteger('deposit_cents')->default(0); // deposit required (online bookings)
            $table->unsignedInteger('refund_due_cents')->default(0); // cash refund owed in person
            $table->string('cancelled_by', 10)->nullable(); // client|salon
            $table->dateTime('hold_expires_at')->nullable();
            $table->timestamp('checked_in_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamp('reminded_at')->nullable();
            $table->timestamps();
            $table->index(['organization_id', 'starts_at']);
            $table->index(['staff_id', 'starts_at']);
            $table->index(['status', 'hold_expires_at']);
        });

        Schema::create('appointment_services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('appointment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 120);
            $table->unsignedSmallInteger('duration_minutes');
            $table->unsignedInteger('price_cents')->default(0);
            $table->unsignedSmallInteger('sort')->default(0);
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('appointment_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('transaction_id')->nullable(); // ledger entry
            $table->string('method', 16)->default('cash'); // cash|card|bank_transfer|online
            $table->string('kind', 10)->default('balance'); // deposit|balance|full|refund
            $table->unsignedInteger('amount_cents');
            $table->string('currency', 3)->default('USD');
            $table->unsignedBigInteger('online_payment_id')->nullable()->index();
            $table->string('reference', 120)->nullable()->unique();
            $table->string('note', 255)->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->index(['organization_id', 'paid_at']);
        });
    }

    public function down(): void
    {
        foreach (['payments', 'appointment_services', 'appointments', 'clients', 'staff_time_off', 'service_staff', 'staff', 'services', 'service_categories', 'salon_settings', 'demo_requests'] as $t) {
            Schema::dropIfExists($t);
        }
        Schema::table('users', fn (Blueprint $table) => $table->dropConstrainedForeignId('organization_id'));
    }
};
