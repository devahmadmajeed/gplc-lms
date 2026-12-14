<?php

namespace Tests\Feature;

use App\Models\FeeCharge;
use App\Models\Student;
use App\Models\User;
use App\Support\StudentRoll;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\LawTestData;
use Tests\TestCase;

class StudentAdmissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_multi_step_store_creates_student_and_enrollment(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $batch = LawTestData::batchLlb2SectionA();

        $response = $this->post(route('students.store'), [
            'batch_id' => $batch->id,
            'roll_no' => '777',
            'enrolled_on' => '2025-09-01',
            'admission_no' => 'ADM-777',
            'full_name' => 'Test Student',
            'father_name' => 'Test Father',
            'gender' => 'male',
            'date_of_birth' => '2010-01-15',
            'cnic' => '35202-1111111-1',
            'email' => 'new@example.test',
            'student_mobile' => '03001112233',
            'parent_mobile' => null,
            'address' => '123 Test Street',
            'reference_note' => 'Walk-in',
            'final_fee_preview' => '120000',
            'fund_rows' => [
                ['label' => 'Library semester fund', 'amount' => '5000'],
                ['label' => 'Class fund', 'amount' => '2000'],
            ],
            'prev_education' => [
                [
                    'institute_name' => 'Previous High School',
                    'degree' => 'Matric',
                    'year' => '2023',
                    'grade_or_marks' => 'A',
                    'completion_status' => null,
                    'roll_no' => null,
                    'reg_no' => null,
                ],
            ],
            'admission_confirm' => '1',
        ]);

        $student = Student::query()->with('previousEducations')->where('full_name', 'Test Student')->firstOrFail();
        $response->assertRedirect(route('students.index', ['status' => 'active']));
        $this->assertEquals('777', $student->currentEnrollment->roll_no);
        $student->load('user');
        $this->assertNotNull($student->user);
        $this->assertSame('student', $student->user->role);
        $this->assertSame('777', $student->user->portal_password);
        $response->assertSessionHas('new_student_credentials', [
            'roll_display' => StudentRoll::display('777'),
            'password' => '777',
        ]);
        $this->assertSame('35202-1111111-1', $student->cnic);
        $this->assertSame('123 Test Street', $student->address);
        $this->assertCount(1, $student->previousEducations);
        $this->assertSame('Previous High School', $student->previousEducations->first()->institute_name);

        $student->refresh();
        $this->assertSame(120000.0, (float) $student->admission_tuition_total);
        $this->assertIsArray($student->admission_fund_rows);
        $this->assertCount(2, $student->admission_fund_rows);
        $this->assertIsArray($student->admission_installments);
        $this->assertCount(3, $student->admission_installments);
        $sum = collect($student->admission_installments)->sum(fn ($r) => (float) ($r['amount'] ?? 0));
        $this->assertEqualsWithDelta(120000.0, $sum, 0.01);

        $ledgerCharges = FeeCharge::query()->where('student_id', $student->id)->get();
        $this->assertCount(5, $ledgerCharges, 'Admission semester funds + three semester tuition installments should post as fee charges.');
        $this->assertTrue($ledgerCharges->contains(fn (FeeCharge $c) => $c->source === 'fund' && str_contains($c->title, 'Library')));
        $this->assertTrue($ledgerCharges->contains(fn (FeeCharge $c) => $c->source === 'semester_installment'));
    }

    public function test_admission_saves_exam_type_and_text_year_on_previous_education(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $batch = LawTestData::batchLlb2SectionA();

        $this->post(route('students.store'), [
            'batch_id' => $batch->id,
            'roll_no' => '779',
            'enrolled_on' => '2025-09-01',
            'full_name' => 'Exam Type Student',
            'father_name' => 'Test Father',
            'gender' => 'male',
            'final_fee_preview' => '120000',
            'fund_rows' => [
                ['label' => 'Library semester fund', 'amount' => '5000'],
            ],
            'prev_education' => [
                [
                    'institute_name' => 'City College',
                    'degree' => 'Intermediate',
                    'year' => '2024 Supply',
                    'grade_or_marks' => 'B',
                    'completion_status' => 'supply',
                    'roll_no' => 'R-100',
                    'reg_no' => 'REG-200',
                ],
            ],
            'admission_confirm' => '1',
        ])->assertRedirect();

        $education = Student::query()
            ->where('full_name', 'Exam Type Student')
            ->firstOrFail()
            ->previousEducations()
            ->firstOrFail();

        $this->assertSame('supply', $education->completion_status);
        $this->assertSame('2024 Supply', $education->year);
        $this->assertSame('Supply', $education->examTypeLabel());
    }

    public function test_cnic_without_dashes_is_stored_formatted(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $batch = LawTestData::batchLlb2SectionA();

        $this->post(route('students.store'), [
            'batch_id' => $batch->id,
            'roll_no' => '778',
            'enrolled_on' => '2025-09-01',
            'full_name' => 'CNIC Format Student',
            'father_name' => 'Test Father',
            'gender' => 'female',
            'cnic' => '3410150325805',
            'final_fee_preview' => '100000',
            'admission_confirm' => '1',
        ])->assertRedirect();

        $student = Student::query()->where('full_name', 'CNIC Format Student')->firstOrFail();
        $this->assertSame('34101-5032580-5', $student->cnic);
    }

    public function test_admission_rejects_roll_already_active_elsewhere_in_institute(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $emptyBatch = LawTestData::batchLlb2SectionA();

        $payload = [
            'batch_id' => $emptyBatch->id,
            'roll_no' => 'A001',
            'enrolled_on' => '2025-09-01',
            'admission_no' => 'ADM-DUP',
            'full_name' => 'Duplicate Roll Test',
            'father_name' => 'Test Father',
            'gender' => 'male',
            'date_of_birth' => '2010-01-15',
            'cnic' => null,
            'email' => null,
            'student_mobile' => null,
            'parent_mobile' => null,
            'address' => null,
            'reference_note' => null,
            'final_fee_preview' => '50000',
            'fund_rows' => [
                ['label' => '', 'amount' => ''],
            ],
            'prev_education' => [
                [
                    'institute_name' => '',
                    'degree' => '',
                    'year' => '',
                    'grade_or_marks' => '',
                    'completion_status' => '',
                    'roll_no' => '',
                    'reg_no' => '',
                ],
            ],
            'admission_confirm' => '1',
        ];

        $this->post(route('students.store'), $payload)
            ->assertSessionHasErrors('roll_no');
    }

    public function test_admission_normalizes_plc_prefix_on_roll(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $batch = LawTestData::batchLlb2SectionA();

        $this->post(route('students.store'), [
            'batch_id' => $batch->id,
            'roll_no' => 'PLC-888',
            'enrolled_on' => '2025-09-01',
            'admission_no' => 'ADM-888',
            'full_name' => 'PLC Roll Student',
            'father_name' => 'Test Father',
            'gender' => 'male',
            'date_of_birth' => '2010-01-15',
            'cnic' => null,
            'email' => null,
            'student_mobile' => null,
            'parent_mobile' => null,
            'address' => null,
            'reference_note' => null,
            'final_fee_preview' => '80000',
            'fund_rows' => [
                ['label' => '', 'amount' => ''],
            ],
            'prev_education' => [
                [
                    'institute_name' => '',
                    'degree' => '',
                    'year' => '',
                    'grade_or_marks' => '',
                    'completion_status' => '',
                    'roll_no' => '',
                    'reg_no' => '',
                ],
            ],
            'admission_confirm' => '1',
        ])->assertRedirect();

        $student = Student::query()->where('full_name', 'PLC Roll Student')->firstOrFail();
        $this->assertSame('888', $student->currentEnrollment->roll_no);
        $student->load('user');
        $this->assertSame('888', $student->user?->portal_password);
    }

    public function test_admission_stores_multiple_student_and_father_mobile_numbers(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $batch = LawTestData::batchLlb2SectionA();

        $this->post(route('students.store'), [
            'batch_id' => $batch->id,
            'roll_no' => '778',
            'enrolled_on' => '2025-09-01',
            'admission_no' => 'ADM-778',
            'full_name' => 'Multi Phone Student',
            'father_name' => 'Test Father',
            'gender' => 'male',
            'date_of_birth' => '2010-01-15',
            'cnic' => null,
            'email' => null,
            'student_mobiles' => [
                ['number' => '03001112233'],
                ['number' => '03004445566'],
            ],
            'parent_mobiles' => [
                ['number' => '03007778888'],
                ['number' => '03009990000'],
            ],
            'address' => null,
            'reference_note' => null,
            'final_fee_preview' => '80000',
            'fund_rows' => [
                ['label' => '', 'amount' => ''],
            ],
            'prev_education' => [
                [
                    'institute_name' => '',
                    'degree' => '',
                    'year' => '',
                    'grade_or_marks' => '',
                    'completion_status' => '',
                    'roll_no' => '',
                    'reg_no' => '',
                ],
            ],
            'admission_confirm' => '1',
        ])->assertRedirect();

        $student = Student::query()->where('full_name', 'Multi Phone Student')->firstOrFail();
        $this->assertSame('03001112233, 03004445566', $student->student_mobile);
        $this->assertSame('03007778888, 03009990000', $student->parent_mobile);
    }

    public function test_admission_creates_portal_login_with_roll_as_password(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $batch = LawTestData::batchLlb2SectionA();

        $this->post(route('students.store'), [
            'batch_id' => $batch->id,
            'roll_no' => 'PLC-999',
            'enrolled_on' => '2025-09-01',
            'admission_no' => 'ADM-999',
            'full_name' => 'Portal Roll Student',
            'father_name' => 'Test Father',
            'gender' => 'male',
            'date_of_birth' => '2010-01-15',
            'cnic' => null,
            'email' => 'portal.roll@example.test',
            'student_mobile' => null,
            'parent_mobile' => null,
            'address' => null,
            'reference_note' => null,
            'final_fee_preview' => '80000',
            'fund_rows' => [
                ['label' => '', 'amount' => ''],
            ],
            'prev_education' => [
                [
                    'institute_name' => '',
                    'degree' => '',
                    'year' => '',
                    'grade_or_marks' => '',
                    'completion_status' => '',
                    'roll_no' => '',
                    'reg_no' => '',
                ],
            ],
            'admission_confirm' => '1',
        ])->assertRedirect()
            ->assertSessionHas('new_student_credentials.password', '999');

        $student = Student::query()->where('full_name', 'Portal Roll Student')->firstOrFail();
        $student->load('user');

        $this->assertSame('999', $student->currentEnrollment->roll_no);
        $this->assertSame('999', $student->user?->portal_password);
        $this->assertTrue(
            auth()->guard('student')->attempt([
                'email' => 'portal.roll@example.test',
                'password' => '999',
            ]),
        );
        auth()->guard('student')->logout();
    }

    public function test_admission_accepts_decimal_concession_and_custom_installments(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $batch = LawTestData::batchLlb2SectionA();

        $response = $this->post(route('students.store'), [
            'batch_id' => $batch->id,
            'roll_no' => '901',
            'enrolled_on' => '2025-09-01',
            'admission_no' => 'ADM-901',
            'full_name' => 'Decimal Fee Student',
            'father_name' => 'Test Father',
            'gender' => 'female',
            'date_of_birth' => '2010-01-15',
            'cnic' => null,
            'email' => null,
            'student_mobile' => null,
            'parent_mobile' => null,
            'address' => null,
            'reference_note' => null,
            'tuition_preview' => '10000.50',
            'concession_preview' => '500.25',
            'final_fee_preview' => '9500.25',
            'installment_preview' => [
                ['amount' => '3166.75'],
                ['amount' => '3166.75'],
                ['amount' => '3166.75'],
            ],
            'fund_rows' => [
                ['label' => '', 'amount' => ''],
            ],
            'prev_education' => [
                [
                    'institute_name' => '',
                    'degree' => '',
                    'year' => '',
                    'grade_or_marks' => '',
                    'completion_status' => '',
                    'roll_no' => '',
                    'reg_no' => '',
                ],
            ],
            'admission_confirm' => '1',
        ]);

        $student = Student::query()->where('full_name', 'Decimal Fee Student')->firstOrFail();
        $response->assertRedirect(route('students.index', ['status' => 'active']));

        $student->refresh();
        $this->assertEqualsWithDelta(10000.50, (float) $student->admission_tuition_total, 0.01);
        $this->assertEqualsWithDelta(500.25, (float) $student->admission_concession_amount, 0.01);
        $this->assertEqualsWithDelta(9500.25, (float) $student->admission_final_fee, 0.01);
        $sum = collect($student->admission_installments)->sum(fn ($r) => (float) ($r['amount'] ?? 0));
        $this->assertEqualsWithDelta(9500.25, $sum, 0.02);
    }

    public function test_quick_admission_creates_student_and_redirects_to_enrollment_slip(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $batch = LawTestData::batchLlb2SectionA();

        $response = $this->post(route('students.store'), [
            'quick_admission' => '1',
            'batch_id' => $batch->id,
            'roll_no' => '888',
            'full_name' => 'Quick Admit Student',
            'father_name' => 'Quick Father',
        ]);

        $student = Student::query()->where('full_name', 'Quick Admit Student')->firstOrFail();
        $response->assertRedirect(route('students.enrollment-slip.print', $student));
        $this->assertSame('888', $student->currentEnrollment->roll_no);
        $this->assertSame('unspecified', $student->gender);
        $student->load('user');
        $this->assertNotNull($student->user);
        $this->assertSame('888', $student->user->portal_password);

        $this->get(route('students.enrollment-slip.print', $student))
            ->assertOk()
            ->assertSee('Admission Enrollment Slip')
            ->assertSee('Quick Admit Student')
            ->assertSee('Quick Father')
            ->assertSee('Student LMS portal')
            ->assertSee('888');
    }

    public function test_step_save_creates_student_and_returns_to_edit_on_same_step(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $batch = LawTestData::batchLlb2SectionA();

        $response = $this->post(route('students.store'), [
            'save_step' => '1',
            'batch_id' => $batch->id,
            'roll_no' => '889',
            'enrolled_on' => '2025-09-01',
            'full_name' => 'Step Save Student',
            'father_name' => 'Step Father',
            'gender' => 'female',
        ]);

        $student = Student::query()->where('full_name', 'Step Save Student')->firstOrFail();
        $response->assertRedirect(route('students.edit', ['student' => $student, 'step' => 1]));
        $this->assertSame('889', $student->currentEnrollment->roll_no);
        $this->assertSame('female', $student->gender);

        $this->get(route('students.edit', ['student' => $student, 'step' => 1]))
            ->assertOk()
            ->assertSee('Step Save Student', false);
    }

    public function test_step_save_on_edit_stays_on_edit_without_admission_confirm(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $student = LawTestData::studentSectionA(1);
        $enrollment = $student->currentEnrollment;
        $this->assertNotNull($enrollment);

        $response = $this->actingAs($admin)->put(route('students.update', $student), [
            'save_step' => '1',
            'batch_id' => $enrollment->batch_id,
            'roll_no' => $enrollment->roll_no,
            'enrolled_on' => $enrollment->enrolled_on?->toDateString() ?? '2025-09-01',
            'full_name' => 'Updated Step Name',
            'father_name' => $student->father_name,
            'gender' => $student->gender,
            'admission_no' => $student->admission_no,
        ]);

        $response->assertRedirect(route('students.edit', ['student' => $student, 'step' => 1]));
        $this->assertSame('Updated Step Name', $student->fresh()->full_name);
    }

    public function test_student_profile_has_print_lms_whatsapp_slip_button(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $student = \Tests\Support\LawTestData::studentSectionA(1);

        $this->actingAs($admin)
            ->get(route('students.show', $student))
            ->assertOk()
            ->assertSee('Print LMS / WhatsApp slip', false)
            ->assertSee(route('students.enrollment-slip.print', $student, false), false);

        $this->actingAs($admin)
            ->get(route('students.enrollment-slip.print', $student))
            ->assertOk()
            ->assertSee($student->full_name, false)
            ->assertSee('Student LMS portal', false)
            ->assertSee('Admission Enrollment Slip', false);
    }
}
