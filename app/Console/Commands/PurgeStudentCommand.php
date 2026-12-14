<?php

namespace App\Console\Commands;

use App\Models\Student;
use App\Services\StudentPermanentDeleteService;
use Illuminate\Console\Command;

/**
 * Permanently removes one student and all fee / enrollment rows (same as the profile UI purge).
 */
class PurgeStudentCommand extends Command
{
    protected $signature = 'lms:purge-student
                            {student_id : Numeric students.id}
                            {--force : Required to delete (safety latch)}
                            {--confirm-name= : Must match the student full_name exactly}
                            {--delete-portal-user : Also delete linked users row when role is student}';

    protected $description = 'Danger: permanently delete one student and all fee, challan, ledger, and enrollment data.';

    public function handle(StudentPermanentDeleteService $purge): int
    {
        if (! $this->option('force')) {
            $this->components->error('Refusing to delete without --force.');

            return self::FAILURE;
        }

        $id = (int) $this->argument('student_id');
        $student = Student::query()->find($id);
        if ($student === null) {
            $this->components->error('No student with id '.$id.'.');

            return self::FAILURE;
        }

        $expectedName = trim($student->full_name);
        $given = trim((string) $this->option('confirm-name'));
        if ($given !== $expectedName) {
            $this->components->error('Use --confirm-name='.json_encode($expectedName, JSON_THROW_ON_ERROR).' (exact full name).');

            return self::FAILURE;
        }

        $purge->purge($student, (bool) $this->option('delete-portal-user'));

        $this->components->info('Student #'.$id.' and related records were removed.');

        return self::SUCCESS;
    }
}
