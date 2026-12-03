<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Marker rows so each trial reminder email (d3 = 3 days before, d0 = on the day it ends) is sent once per salon. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trial_reminders', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->string('kind', 8);
            $table->timestamp('sent_at')->nullable();
            $table->unique(['organization_id', 'kind']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trial_reminders');
    }
};
