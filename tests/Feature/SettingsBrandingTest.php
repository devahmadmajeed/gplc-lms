<?php

namespace Tests\Feature;

use App\Models\Institute;
use App\Models\User;
use App\Support\InstituteBranding;
use App\Support\StudentRoll;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SettingsBrandingTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_settings_page_with_saved_header_logo(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        Institute::query()->create([
            'name' => 'Test College',
            'code' => 'TC',
            'brand_header_logo_path' => 'app/public/institute-branding/header.png',
        ]);

        $this->actingAs($user)
            ->get(route('settings.index'))
            ->assertOk()
            ->assertSee('institute-branding/header.png', false);
    }

    public function test_admin_can_update_roll_number_prefix(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        Institute::query()->create([
            'name' => 'Test College',
            'code' => 'PLC',
        ]);

        $this->actingAs($user)
            ->put(route('settings.update'), [
                'roll_number_prefix' => 'ABC',
            ])
            ->assertRedirect(route('settings.index'));

        $this->assertSame('ABC', Institute::query()->first()->roll_number_prefix);
        $this->assertSame('ABC-', StudentRoll::prefix());
    }

    public function test_admin_can_update_brand_display_name(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['role' => 'admin']);
        Institute::query()->create([
            'name' => 'Test College',
            'code' => 'TC',
        ]);

        $this->actingAs($user)
            ->put(route('settings.update'), [
                'brand_display_name' => 'My LMS Display',
            ])
            ->assertRedirect(route('settings.index'))
            ->assertSessionHas('status');

        $this->assertSame('My LMS Display', Institute::query()->first()->brand_display_name);
    }

    public function test_header_logo_appears_on_student_login_page(): void
    {
        Storage::fake('public');
        Institute::query()->create([
            'name' => 'Test College',
            'code' => 'TC',
            'brand_header_logo_path' => 'institute-branding/header.png',
        ]);
        Storage::disk('public')->put('institute-branding/header.png', 'fake-png');

        $this->get(route('login.student'))
            ->assertOk()
            ->assertSee('storage/institute-branding/header.png', false);
    }

    public function test_admin_can_upload_header_logo(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['role' => 'admin']);
        Institute::query()->create([
            'name' => 'Test College',
            'code' => 'TC',
        ]);

        $file = UploadedFile::fake()->image('header.png', 120, 40);

        $this->actingAs($user)
            ->put(route('settings.update'), [
                'header_logo' => $file,
            ])
            ->assertRedirect(route('settings.index'));

        $path = Institute::query()->first()->brand_header_logo_path;
        $this->assertNotNull($path);
        Storage::disk('public')->assertExists($path);
    }

    public function test_admin_can_upload_receipt_right_logo(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['role' => 'admin']);
        Institute::query()->create([
            'name' => 'Test College',
            'code' => 'TC',
        ]);

        $file = UploadedFile::fake()->image('receipt-right.png', 120, 40);

        $this->actingAs($user)
            ->put(route('settings.update'), [
                'app_timezone' => array_key_first(config('lms.timezones', ['Asia/Karachi' => 'Pakistan'])),
                'receipt_logo_right' => $file,
            ])
            ->assertRedirect(route('settings.index'));

        $path = Institute::query()->first()->brand_receipt_logo_right_path;
        $this->assertNotNull($path);
        Storage::disk('public')->assertExists(str_replace('app/public/', '', $path));
    }

    public function test_admin_can_upload_attendance_sheet_right_logo(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['role' => 'admin']);
        Institute::query()->create([
            'name' => 'Test College',
            'code' => 'TC',
        ]);

        $file = UploadedFile::fake()->image('attendance-right.png', 120, 40);

        $this->actingAs($user)
            ->put(route('settings.update'), [
                'app_timezone' => array_key_first(config('lms.timezones', ['Asia/Karachi' => 'Pakistan'])),
                'attendance_sheet_logo_right' => $file,
            ])
            ->assertRedirect(route('settings.index'));

        $path = Institute::query()->first()->brand_attendance_sheet_logo_right_path;
        $this->assertNotNull($path);
        Storage::disk('public')->assertExists(str_replace('app/public/', '', $path));
    }

    public function test_challan_sheet_logo_never_uses_receipt_logo_path(): void
    {
        Institute::query()->create([
            'name' => 'Test College',
            'code' => 'TC',
        ]);

        $logo = InstituteBranding::challanSheetLogoUrl();
        $this->assertStringNotContainsString('reciept-logo', $logo);
    }

    public function test_admin_can_save_featured_youtube_video(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        Institute::query()->create([
            'name' => 'Test College',
            'code' => 'TC',
        ]);

        $this->actingAs($user)
            ->put(route('settings.update'), [
                'dashboard_youtube_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            ])
            ->assertRedirect(route('settings.index'));

        $this->assertSame('dQw4w9WgXcQ', Institute::query()->first()->dashboard_youtube_video_id);
        $this->assertNotNull(InstituteBranding::dashboardYoutubeEmbedUrl());
    }

    public function test_challan_sheet_branding_urls_resolve(): void
    {
        Institute::query()->create([
            'name' => 'Test College',
            'code' => 'TC',
        ]);

        $logo = InstituteBranding::challanSheetLogoUrl();
        $stamp = InstituteBranding::challanSheetStampUrl();

        $this->assertNotSame('', $logo);
        $this->assertNotSame('', $stamp);
        $this->assertTrue(
            str_contains($logo, 'default-logo.svg')
            || str_contains($logo, 'challan')
            || str_contains($logo, 'storage/')
        );
        $this->assertTrue(
            str_contains($stamp, 'default-stamp.svg')
            || str_contains($stamp, 'challan')
            || str_contains($stamp, 'storage/')
        );
    }

    public function test_admin_can_upload_lms_qr_for_enrollment_slip(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['role' => 'admin']);
        Institute::query()->create([
            'name' => 'Test College',
            'code' => 'TC',
        ]);

        $file = UploadedFile::fake()->image('lms-qr.png', 200, 200);

        $this->actingAs($user)
            ->put(route('settings.update'), [
                'app_timezone' => array_key_first(config('lms.timezones', ['Asia/Karachi' => 'Pakistan'])),
                'lms_qr' => $file,
                'brand_contact_phone' => '+92 300 1234567',
                'brand_contact_email' => 'office@college.test',
            ])
            ->assertRedirect(route('settings.index'));

        $institute = Institute::query()->firstOrFail();
        $this->assertNotNull($institute->brand_lms_qr_path);
        Storage::disk('public')->assertExists(str_replace('app/public/', '', $institute->brand_lms_qr_path));
        $this->assertSame('+92 300 1234567', $institute->brand_contact_phone);
        $this->assertSame('office@college.test', $institute->brand_contact_email);
        $this->assertSame('+92 300 1234567', InstituteBranding::printContactFooter()['phone']);
    }

    public function test_admin_can_save_lms_qr_link_and_center_icon(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['role' => 'admin']);
        Institute::query()->create([
            'name' => 'Test College',
            'code' => 'TC',
        ]);

        $icon = UploadedFile::fake()->image('lms-icon.png', 64, 64);

        $this->actingAs($user)
            ->put(route('settings.update'), [
                'app_timezone' => array_key_first(config('lms.timezones', ['Asia/Karachi' => 'Pakistan'])),
                'lms_qr_url' => 'https://college.test/?portal=student',
                'lms_qr_icon' => $icon,
            ])
            ->assertRedirect(route('settings.index'));

        $institute = Institute::query()->firstOrFail();
        $this->assertSame('https://college.test/?portal=student', $institute->brand_lms_qr_url);
        $this->assertNotNull($institute->brand_lms_qr_icon_path);
        $this->assertNotNull(InstituteBranding::enrollmentSlipLmsQrDataUrl());
    }

    public function test_admin_can_save_interview_sheet_totals(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        Institute::query()->create([
            'name' => 'Test College',
            'code' => 'TC',
        ]);

        $this->actingAs($user)
            ->put(route('settings.update'), [
                'app_timezone' => array_key_first(config('lms.timezones', ['Asia/Karachi' => 'Pakistan'])),
                'interview_sheet_inter_total' => '1100',
                'interview_sheet_english_i_total' => '200',
                'interview_sheet_english_ii_total' => '200',
                'interview_sheet_lat_total' => '100',
            ])
            ->assertRedirect(route('settings.index'));

        $institute = Institute::query()->firstOrFail();
        $this->assertSame('1100', $institute->interview_sheet_inter_total);
        $this->assertSame('Inter', InstituteBranding::interviewSheetColumnLabel('Inter', $institute->interview_sheet_inter_total));
        $this->assertSame('English-I (200)', InstituteBranding::interviewSheetColumnLabel('English-I', $institute->interview_sheet_english_i_total));
    }
}
