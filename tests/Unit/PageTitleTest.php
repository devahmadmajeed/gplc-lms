<?php

namespace Tests\Unit;

use App\Support\PageTitle;
use Tests\TestCase;

class PageTitleTest extends TestCase
{
    public function test_format_returns_page_title_directly(): void
    {
        config(['lms.page_title_brand' => 'Premier Law College']);

        $this->assertSame('Students', PageTitle::format('Students'));
    }

    public function test_format_strips_legacy_app_name_suffix(): void
    {
        config([
            'lms.page_title_brand' => 'Premier Law College',
            'app.name' => 'Premier Law College, Gujranwala',
        ]);

        $this->assertSame(
            'Students',
            PageTitle::format('Students — Premier Law College, Gujranwala')
        );
    }

    public function test_format_returns_brand_only_when_page_title_empty(): void
    {
        config([
            'lms.page_title_brand' => 'Premier Law College',
            'app.name' => 'Premier Law College, Gujranwala',
        ]);

        $this->assertSame('Premier Law College', PageTitle::format(''));
        $this->assertSame('Premier Law College', PageTitle::format('Premier Law College, Gujranwala'));
    }
}
