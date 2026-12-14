<?php

namespace Tests;

use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    public function actingAs(Authenticatable $user, $guard = null): static
    {
        if ($guard === null && $user instanceof User) {
            $guard = match ($user->role) {
                'student' => 'student',
                'teacher' => 'teacher',
                default => 'admin',
            };
        }

        return parent::actingAs($user, $guard);
    }
}
