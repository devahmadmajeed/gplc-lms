<?php

namespace Tests\Unit;

use App\Support\PortalNamespace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortalNamespaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_route_mapping_for_assignments(): void
    {
        $this->assertSame('teacher.assignments.index', PortalNamespace::teacherRouteForAdmin('assignments.index'));
        $this->assertSame('assignments.index', PortalNamespace::adminRouteForTeacher('teacher.assignments.index'));
    }

    public function test_timetable_route_alias_mapping(): void
    {
        $this->assertSame('teacher.timetable', PortalNamespace::teacherRouteForAdmin('timetable.index'));
        $this->assertSame('timetable.index', PortalNamespace::adminRouteForTeacher('teacher.timetable'));
    }
}
