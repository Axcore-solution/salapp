<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Support\Access;

abstract class Controller
{
    /** Message safe to show a visitor: our own RuntimeExceptions carry readable text, database errors (also RuntimeExceptions) must never reach the page. */
    protected static function safeMessage(\Throwable $e): string
    {
        if ($e instanceof \Illuminate\Database\QueryException || $e instanceof \PDOException) {
            report($e);

            return __('Something went wrong. Please try again.');
        }

        return $e->getMessage();
    }

    /** Fails with 403 unless the signed-in user may see this appointment (staff only see their own). */
    protected function seeAppointment(Appointment $a): Appointment
    {
        abort_unless(Access::canSee(auth()->user(), $a), 403);

        return $a;
    }
}
