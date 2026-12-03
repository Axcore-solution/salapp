<?php

namespace App\Support;

use App\Models\Appointment;
use App\Models\Staff;
use App\Models\User;

/** Who may see what. owner + reception see everything of their salon; staff only their own calendar. */
final class Access
{
    public static function isStaffOnly(?User $u): bool
    {
        return $u && ! $u->hasAnyRole(['owner', 'reception']) && $u->hasRole('staff');
    }

    public static function staffIdFor(?User $u): ?int
    {
        return $u ? Staff::where('user_id', $u->id)->value('id') : null;
    }

    public static function canSee(?User $u, Appointment $a): bool
    {
        if (! $u || (int) $u->organization_id !== (int) $a->organization_id) {
            return false;
        }

        return ! self::isStaffOnly($u) || (int) $a->staff_id === (int) self::staffIdFor($u);
    }

    /** Applies the staff restriction to an appointment query. */
    public static function scope($query, ?User $u)
    {
        if (self::isStaffOnly($u)) {
            $query->where('appointments.staff_id', self::staffIdFor($u) ?: 0);
        }

        return $query;
    }
}
