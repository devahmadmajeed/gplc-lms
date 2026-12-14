<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AcademicModuleSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_academic_routes_return_ok_when_authenticated(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $this->get(route('academic.years.index'))->assertRedirect(route('batches.index').'#years');
        $this->get(route('academic.levels.index'))->assertRedirect(route('batches.index').'#levels');

        $routes = [
            'academic.subjects.index',
            'batches.index',
            'timetable.index',
            'assignments.index',
            'assignments.tracking',
            'attendance.index',
            'attendance.sheets',
            'attendance.report',
        ];

        foreach ($routes as $name) {
            $this->get(route($name))->assertOk();
        }
    }
}
