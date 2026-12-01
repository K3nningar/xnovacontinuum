<?php

namespace App\Services;

use App\Models\User;

class MerchantAccess
{
    public function available(User $user): bool
    {
        if (app(AdminAccess::class)->highestLevel($user) >= 1) {
            return true;
        }

        $time = now('Europe/Zurich');

        return $user->universe_id !== null
            && (int) $user->officer_merchant_level > 0
            && app(GameModules::class)->officerEnabled(616, $user->universe_id)
            && ($time->isWeekend()
                || ($time->isFriday() && $time->hour >= 19)
                || ($time->isMonday() && $time->hour < 3));
    }
}
