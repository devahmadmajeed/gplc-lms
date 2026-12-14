<?php

namespace App\Console\Commands;

use App\Models\Batch;
use App\Models\Student;
use App\Models\StudentBatchEnrollment;
use App\Support\StoredPublicPath;
use App\Support\StudentRoll;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Imports step-1 student rows from student-info CSV (Premier export format).
 */
class ImportStudentsFromStudentInfoCsv extends Command
{
    protected $signature = 'students:import-info
        {--batch= : ID of the active batch to enroll every imported student in}
        {--csv= : CSV path (default: base_path("student-info/Student info.csv"))}
        {--default-enrolled=2025-08-01 : Date used when Enrolled Date is empty or NULL}
        {--dry-run : Parse and validate only; do not write DB or files}
        {--skip-photos : Do not download picture URLs}
        {--allow-inactive-batch : Allow using a batch marked inactive}';

    protected $description = 'Import students from student-info CSV into one batch and save photos under storage/app/public/students/photos';

    public function handle(): int
    {
        $batchId = $this->option('batch');
        if ($batchId === null || $batchId === '') {
            $this->error('Pass --batch=<id> (an active class batch). Example batches:');
            $rows = Batch::query()
                ->with(['academicYear', 'academicLevel'])
                ->where('is_active', true)
                ->orderBy('id')
                ->limit(25)
                ->get();
            foreach ($rows as $b) {
                $this->line("  {$b->id} — {$b->displayLabel()}");
            }
            if ($rows->isEmpty()) {
                $this->warn('No active batches found. Create one under Batches first.');
            }

            return self::INVALID;
        }

        $batch = Batch::query()->with(['academicYear', 'academicLevel'])->find((int) $batchId);
        if ($batch === null) {
            $this->error("Batch {$batchId} not found.");

            return self::INVALID;
        }
        if (! $batch->is_active && ! $this->option('allow-inactive-batch')) {
            $this->error('Batch is inactive. Use --allow-inactive-batch to override.');

            return self::INVALID;
        }

        $csvPath = $this->option('csv') ?: base_path('student-info/Student info.csv');
        if (! is_readable($csvPath)) {
            $this->error("CSV not readable: {$csvPath}");

            return self::INVALID;
        }

        $defaultEnrolled = $this->option('default-enrolled') ?: '2025-08-01';
        try {
            Carbon::parse($defaultEnrolled)->toDateString();
        } catch (\Throwable) {
            $this->error('--default-enrolled must be a valid date.');

            return self::INVALID;
        }

        $dryRun = (bool) $this->option('dry-run');
        $skipPhotos = (bool) $this->option('skip-photos');

        $handle = fopen($csvPath, 'rb');
        if ($handle === false) {
            $this->error('Could not open CSV.');

            return self::FAILURE;
        }

        $header = fgetcsv($handle);
        if ($header === false) {
            fclose($handle);
            $this->error('CSV is empty.');

            return self::FAILURE;
        }
        $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) ($header[0] ?? ''));
        $header = array_map(static fn ($h) => trim((string) $h), $header);

        $col = array_flip($header);
        $requiredCols = ['Roll No', 'Full Name', 'Father Name', 'Gender'];
        foreach ($requiredCols as $c) {
            if (! isset($col[$c])) {
                fclose($handle);
                $this->error("CSV missing column: {$c}");

                return self::INVALID;
            }
        }

        $instituteId = (int) $batch->institute_id;
        $created = 0;
        $skipped = 0;
        $photoOk = 0;
        $photoFail = 0;
        $lineNo = 1;

        while (($row = fgetcsv($handle)) !== false) {
            $lineNo++;
            if ($this->rowIsEmpty($row)) {
                continue;
            }

            $get = static function (string $name) use ($row, $col): string {
                $i = $col[$name] ?? null;

                return $i !== null ? trim((string) ($row[$i] ?? '')) : '';
            };

            $rollRaw = $get('Roll No');
            $roll = StudentRoll::normalize($rollRaw);
            if ($roll === '') {
                $this->warn("Line {$lineNo}: empty roll, skipped.");
                $skipped++;

                continue;
            }

            if (StudentRoll::isActiveRollTakenInInstitute($roll, $instituteId, null)) {
                $this->warn("Line {$lineNo}: roll {$roll} already active in institute, skipped.");
                $skipped++;

                continue;
            }

            $fullName = $get('Full Name');
            $fatherName = $get('Father Name');
            if ($fullName === '' || $fatherName === '') {
                $this->warn("Line {$lineNo}: missing name, skipped.");
                $skipped++;

                continue;
            }

            $gender = $this->normalizeGender($get('Gender'));
            $dob = $this->parseDateOrNull($get('Date of Birth'));
            $enrolledOn = $this->parseEnrolledDate($get('Enrolled Date'), $defaultEnrolled);
            $cnic = $this->truncate($this->normalizeCnic($get('CNIC/ID')), 32);
            $email = $this->normalizeEmail($get('Email'));
            $studentMobile = $this->normalizeMobile($get('Student Mobile'));
            $parentMobile = $this->normalizeMobile($get('Father Mobile'));
            $address = $get('Address');
            $pictureUrl = trim($get('Picture Link'));

            if ($dryRun) {
                $this->line("[dry-run] {$roll} — {$fullName}");
                $created++;

                continue;
            }

            $picturePath = null;
            if (! $skipPhotos && $pictureUrl !== '' && str_starts_with(strtolower($pictureUrl), 'http')) {
                $picturePath = $this->downloadPhoto($pictureUrl, $roll);
                if ($picturePath !== null) {
                    $photoOk++;
                } else {
                    $photoFail++;
                    $this->warn("Line {$lineNo}: photo download failed for {$fullName}");
                }
            }

            try {
                DB::transaction(function () use (
                    $batch,
                    $roll,
                    $enrolledOn,
                    $fullName,
                    $fatherName,
                    $gender,
                    $dob,
                    $cnic,
                    $email,
                    $studentMobile,
                    $parentMobile,
                    $address,
                    $picturePath,
                ): void {
                    $student = Student::query()->create([
                        'institute_id' => $batch->institute_id,
                        'user_id' => null,
                        'admission_no' => null,
                        'full_name' => $fullName,
                        'father_name' => $fatherName,
                        'email' => $email,
                        'gender' => $gender,
                        'date_of_birth' => $dob,
                        'cnic' => $cnic !== '' ? $cnic : null,
                        'student_mobile' => $studentMobile,
                        'parent_mobile' => $parentMobile,
                        'address' => $address !== '' ? $address : null,
                        'reference_note' => null,
                        'picture_path' => $picturePath,
                        'admission_tuition_total' => null,
                        'admission_concession_amount' => null,
                        'admission_final_fee' => null,
                        'admission_fund_rows' => null,
                        'admission_installments' => null,
                        'is_active' => true,
                    ]);

                    StudentBatchEnrollment::query()->create([
                        'student_id' => $student->id,
                        'batch_id' => $batch->id,
                        'roll_no' => $roll,
                        'enrolled_on' => $enrolledOn,
                        'status' => 'active',
                        'left_on' => null,
                    ]);
                });
                $created++;
            } catch (\Throwable $e) {
                $skipped++;
                $this->error("Line {$lineNo}: {$fullName} — ".$e->getMessage());
            }
        }

        fclose($handle);

        $this->newLine();
        $this->info($dryRun ? 'Dry run complete.' : 'Import complete.');
        $this->table(
            ['Metric', 'Count'],
            [
                [$dryRun ? 'Rows OK (dry)' : 'Students created', (string) $created],
                ['Skipped / errors', (string) $skipped],
                ...($dryRun || $skipPhotos ? [] : [['Photos saved', (string) $photoOk], ['Photo failures', (string) $photoFail]]),
            ],
        );
        $this->line('Batch: '.$batch->displayLabel()." (ID {$batch->id})");

        return self::SUCCESS;
    }

    private function rowIsEmpty(array $row): bool
    {
        foreach ($row as $cell) {
            if (trim((string) $cell) !== '') {
                return false;
            }
        }

        return true;
    }

    private function normalizeGender(string $raw): string
    {
        $t = strtolower(trim($raw));

        return match ($t) {
            'male', 'm' => 'male',
            'female', 'f' => 'female',
            default => 'unspecified',
        };
    }

    private function parseDateOrNull(string $raw): ?string
    {
        $raw = trim($raw);
        if ($raw === '' || strtoupper($raw) === 'NULL') {
            return null;
        }
        try {
            return Carbon::parse($raw)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    private function parseEnrolledDate(string $raw, string $default): string
    {
        $raw = trim($raw);
        if ($raw === '' || strtoupper($raw) === 'NULL') {
            return Carbon::parse($default)->toDateString();
        }
        try {
            return Carbon::parse($raw)->toDateString();
        } catch (\Throwable) {
            return Carbon::parse($default)->toDateString();
        }
    }

    private function normalizeCnic(string $raw): string
    {
        return trim(preg_replace('/\s+/', '', $raw) ?? '');
    }

    private function normalizeEmail(string $raw): ?string
    {
        $raw = trim($raw);
        if ($raw === '' || strtoupper($raw) === 'NULL') {
            return null;
        }
        $raw = str_replace(',', '.', $raw);
        if (! filter_var($raw, FILTER_VALIDATE_EMAIL)) {
            return null;
        }

        return Str::limit($raw, 255, '');
    }

    private function normalizeMobile(string $raw): ?string
    {
        $raw = trim($raw);
        if ($raw === '' || strtoupper($raw) === 'NULL') {
            return null;
        }
        $parts = preg_split('/[\s,;|]+/', $raw, -1, PREG_SPLIT_NO_EMPTY);
        $first = $parts[0] ?? '';
        $digits = preg_replace('/[^\d+]/', '', $first) ?? '';
        $out = $this->truncate($digits !== '' ? $digits : $first, 32);

        return $out !== '' ? $out : null;
    }

    private function truncate(string $value, int $max): string
    {
        if (strlen($value) <= $max) {
            return $value;
        }

        return substr($value, 0, $max);
    }

    private function encodeUrlForHttp(string $url): string
    {
        $url = trim($url);
        if (preg_match('#^(https?://[^/]+)(.*)$#i', $url, $m)) {
            return $m[1].str_replace(' ', '%20', $m[2]);
        }

        return $url;
    }

    private function downloadPhoto(string $url, string $roll): ?string
    {
        $url = $this->encodeUrlForHttp($url);
        try {
            $response = Http::timeout(90)
                ->connectTimeout(15)
                ->retry(2, 500)
                ->withHeaders(['Accept' => 'image/*,*/*;q=0.8'])
                ->get($url);
        } catch (\Throwable) {
            return null;
        }

        if (! $response->successful()) {
            return null;
        }

        $body = $response->body();
        if ($body === '' || ! $this->looksLikeImageBinary($body)) {
            return null;
        }

        $ext = $this->guessImageExtension($url, $response->header('Content-Type'));
        $safeRoll = preg_replace('/[^a-zA-Z0-9_-]/', '', $roll) ?: 'roll';
        $filename = 'import-'.$safeRoll.'-'.Str::lower(Str::random(8)).'.'.$ext;
        $relative = 'students/photos/'.$filename;

        Storage::disk('public')->put($relative, $body);

        return StoredPublicPath::forDatabase($relative);
    }

    private function guessImageExtension(string $url, ?string $contentType): string
    {
        $path = parse_url($url, PHP_URL_PATH) ?? '';
        $basename = strtolower(basename($path));
        foreach (['.jpeg', '.jpg', '.png', '.webp', '.gif'] as $suffix) {
            if (str_contains($basename, $suffix)) {
                return ltrim($suffix, '.') === 'jpeg' ? 'jpg' : ltrim($suffix, '.');
            }
        }

        $ct = strtolower((string) $contentType);
        if (str_contains($ct, 'png')) {
            return 'png';
        }
        if (str_contains($ct, 'webp')) {
            return 'webp';
        }
        if (str_contains($ct, 'gif')) {
            return 'gif';
        }

        return 'jpg';
    }

    private function looksLikeImageBinary(string $body): bool
    {
        if (strlen($body) < 24) {
            return false;
        }

        return str_starts_with($body, "\xFF\xD8\xFF")
            || str_starts_with($body, "\x89PNG\r\n\x1a\n")
            || (str_starts_with($body, 'RIFF') && str_contains(substr($body, 0, 16), 'WEBP'))
            || str_starts_with($body, 'GIF87a')
            || str_starts_with($body, 'GIF89a');
    }
}
