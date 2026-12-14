<?php

namespace App\Support;

use App\Models\User;

/**
 * Portal sign-in passwords stored for admin visibility (institute-managed accounts).
 */
final class PortalCredentials
{
    public static function applyPassword(User $user, string $plain): void
    {
        $user->password = $plain;
        $user->portal_password = $plain;
    }

    /** Persist hashed sign-in password and plain portal_password for admin display. */
    public static function savePassword(User $user, string $plain): void
    {
        $user->password = $plain;
        $user->save();

        User::query()->whereKey($user->id)->update(['portal_password' => $plain]);
        $user->portal_password = $plain;
    }
}
