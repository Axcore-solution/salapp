<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Support\Access;

abstract class Controller
{
    /** Fails with 403 unless the signed-in user may see this appointment (staff only see their own). */
    protected function seeAppointment(Appointment $a): Appointment
    {
        abort_unless(Access::canSee(auth()->user(), $a), 403);

        return $a;
    }
}
