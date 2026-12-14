<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\LawTestData;
use Tests\TestCase;

class StudentEditTest extends TestCase
{
    use RefreshDatabase;

    public function test_edit_and_update_change_student_profile(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();
        $student = LawTestData::studentSectionA(1);
        $enrollment = $student->currentEnrollment;
        $this->assertNotNull($enrollment);

        $this->actingAs($user)
            ->get(route('students.edit', $student))
            ->assertOk()
            ->assertSee('Section 1', false);

        $this->actingAs($user)->put(route('students.update', $student), [
            'batch_id' => $enrollment->batch_id,
            'roll_no' => $enrollment->roll_no,
            'enrolled_on' => $enrollment->enrolled_on->toDateString(),
            'admission_no' => $student->admission_no,
            'full_name' => 'LLB Student A 001 Updated',
            'father_name' => $student->father_name,
            'gender' => $student->gender,
            'date_of_birth' => $student->date_of_birth?->toDateString(),
            'cnic' => $student->cnic,
            'email' => $student->email,
            'student_mobile' => $student->student_mobile,
            'parent_mobile' => $student->parent_mobile,
            'address' => $student->address,
            'reference_note' => $student->reference_note,
            'final_fee_preview' => '90000',
            'fund_rows' => [
                ['label' => '', 'amount' => ''],
            ],
            'prev_education' => [
                [
                    'institute_name' => '',
                    'degree' => '',
                    'completion_status' => '',
                    'year' => '',
                    'grade_or_marks' => '',
                    'roll_no' => '',
                    'reg_no' => '',
                ],
            ],
            'admission_confirm' => '1',
        ])->assertRedirect(route('students.show', $student));

        $student->refresh();
        $this->assertSame('LLB Student A 001 Updated', $student->full_name);
        $this->assertSame(90000.0, (float) $student->admission_tuition_total);
        $this->assertIsArray($student->admission_installments);
        $this->assertCount(3, $student->admission_installments);
    }
}
