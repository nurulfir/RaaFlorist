<?php

namespace App\Policies;

use App\Models\User;

class ReportPolicy
{
    /** Laporan keuangan & laba rugi hanya untuk owner (FR-08). */
    public function view(User $user): bool
    {
        return $user->isOwner();
    }
}
