<?php

namespace Tests\Unit;

use App\Support\StoredPublicPath;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StoredPublicPathTest extends TestCase
{
    public function test_store_uses_original_filename(): void
    {
        Storage::fake('public');

        $file = UploadedFile::fake()->create('My Lecture Notes.pdf', 10, 'application/pdf');
        $stored = StoredPublicPath::store($file, 'important-materials/pdf');

        $this->assertSame(
            'app/public/important-materials/pdf/My Lecture Notes.pdf',
            $stored,
        );
        Storage::disk('public')->assertExists('important-materials/pdf/My Lecture Notes.pdf');
    }

    public function test_store_adds_suffix_when_filename_already_exists(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('important-materials/pdf/report.pdf', 'existing');

        $file = UploadedFile::fake()->create('report.pdf', 10, 'application/pdf');
        $stored = StoredPublicPath::store($file, 'important-materials/pdf');

        $this->assertSame(
            'app/public/important-materials/pdf/report-2.pdf',
            $stored,
        );
        Storage::disk('public')->assertExists('important-materials/pdf/report-2.pdf');
    }

    public function test_store_strips_apostrophes_that_trip_host_waf(): void
    {
        Storage::fake('public');

        $file = UploadedFile::fake()->create("Occupiers' Liability Rights o(1).docx", 10, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        $stored = StoredPublicPath::store($file, 'submissions/assignments');

        $this->assertSame(
            'app/public/submissions/assignments/Occupiers Liability Rights o(1).docx',
            $stored,
        );
        $this->assertStringNotContainsString("'", $stored);
        Storage::disk('public')->assertExists('submissions/assignments/Occupiers Liability Rights o(1).docx');
    }
}
