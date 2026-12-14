<?php

namespace Tests\Unit;

use App\Support\EnrollmentSlipQrCode;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class EnrollmentSlipQrCodeTest extends TestCase
{
    public function test_generates_data_uri_from_link(): void
    {
        $dataUri = EnrollmentSlipQrCode::dataUrlFromLink('https://example.test/?portal=student');
        $this->assertNotNull($dataUri);
        $this->assertStringStartsWith('data:image/png;base64,', $dataUri);
    }

    public function test_generates_data_uri_with_center_icon(): void
    {
        $icon = UploadedFile::fake()->image('icon.png', 64, 64);

        $dataUri = EnrollmentSlipQrCode::dataUrlFromLink('https://example.test/channel', $icon->getPathname());
        $this->assertNotNull($dataUri);
        $this->assertStringStartsWith('data:image/png;base64,', $dataUri);
    }

    public function test_returns_null_for_empty_link(): void
    {
        $this->assertNull(EnrollmentSlipQrCode::dataUrlFromLink(''));
        $this->assertNull(EnrollmentSlipQrCode::dataUrlFromLink(null));
    }
}
