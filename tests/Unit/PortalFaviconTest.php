<?php

namespace Tests\Unit;

use App\Support\PortalFavicon;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Tests\TestCase;

class PortalFaviconTest extends TestCase
{
    public function test_login_page_uses_portal_query_for_favicon(): void
    {
        $request = Request::create('/login?portal=teacher', 'GET');
        $request->setRouteResolver(fn () => new Route('GET', '/login', fn () => null)->name('login'));

        $this->assertSame('teacher', PortalFavicon::resolvePortal($request));
        $this->assertStringContainsString('favicons/teacher.svg', PortalFavicon::url($request));
    }

    public function test_student_route_uses_student_favicon(): void
    {
        $request = Request::create('/student/dashboard', 'GET');
        $request->setRouteResolver(fn () => new Route('GET', '/student/dashboard', fn () => null)->name('student.dashboard'));

        $this->assertSame('student', PortalFavicon::resolvePortal($request));
        $this->assertStringContainsString('favicons/student.svg', PortalFavicon::url($request));
    }

    public function test_landing_page_uses_default_favicon(): void
    {
        $request = Request::create('/', 'GET');

        $this->assertSame('default', PortalFavicon::resolvePortal($request));
        $this->assertStringContainsString('favicons/default.svg', PortalFavicon::url($request));
    }
}
