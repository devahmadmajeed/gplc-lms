<?php

use App\Models\FeeCharge;
use App\Models\Institute;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\LawTestData;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
});

test('admin can view and save challan settings with fixed due date', function () {
    $admin = User::query()->where('role', 'admin')->firstOrFail();
    $institute = Institute::query()->firstOrFail();

    $this->actingAs($admin)
        ->get(route('fees.challan-settings'))
        ->assertOk()
        ->assertSee('Challan Setting', false)
        ->assertSee('Student chooses the due date', false)
        ->assertSee('Fixed due date for all students', false);

    $this->actingAs($admin)
        ->put(route('fees.challan-settings.update'), [
            'student_challan_due_mode' => 'fixed',
            'student_challan_fixed_due_on' => '2026-09-15',
        ])
        ->assertRedirect(route('fees.challan-settings'));

    $institute->refresh();
    expect($institute->student_challan_due_mode)->toBe('fixed')
        ->and($institute->student_challan_fixed_due_on->toDateString())->toBe('2026-09-15');
});

test('admin can switch challan settings back to student choice', function () {
    $admin = User::query()->where('role', 'admin')->firstOrFail();
    $institute = Institute::query()->firstOrFail();
    $institute->update([
        'student_challan_due_mode' => 'fixed',
        'student_challan_fixed_due_on' => '2026-09-15',
    ]);

    $this->actingAs($admin)
        ->put(route('fees.challan-settings.update'), [
            'student_challan_due_mode' => 'student_choice',
            'student_challan_fixed_due_on' => '2026-09-15',
        ])
        ->assertRedirect(route('fees.challan-settings'));

    $institute->refresh();
    expect($institute->student_challan_due_mode)->toBe('student_choice')
        ->and($institute->student_challan_fixed_due_on)->toBeNull();
});

test('fixed mode requires a due date', function () {
    $admin = User::query()->where('role', 'admin')->firstOrFail();

    $this->actingAs($admin)
        ->from(route('fees.challan-settings'))
        ->put(route('fees.challan-settings.update'), [
            'student_challan_due_mode' => 'fixed',
            'student_challan_fixed_due_on' => '',
        ])
        ->assertRedirect(route('fees.challan-settings'))
        ->assertSessionHasErrors('student_challan_fixed_due_on');
});

test('assistant cannot access challan settings', function () {
    $assistant = User::factory()->assistant()->create([
        'permissions' => ['fees'],
    ]);

    $this->actingAs($assistant, 'admin')
        ->get(route('fees.challan-settings'))
        ->assertRedirect(route('dashboard'));
});

test('student portal shows selectable due date by default', function () {
    $student = LawTestData::studentSectionA(1);
    $studentUser = User::factory()->student()->create([
        'email' => 'challan-student-choice@example.test',
        'name' => $student->full_name,
    ]);
    $student->update(['user_id' => $studentUser->id]);

    $this->actingAs($studentUser, 'student')
        ->get(route('student.challan'))
        ->assertOk()
        ->assertSee('name="due_on"', false)
        ->assertSee('type="date"', false)
        ->assertDontSee('Set by the office', false);
});

test('student portal shows fixed due date and print uses it even when another date is posted', function () {
    $institute = Institute::query()->firstOrFail();
    $institute->update([
        'student_challan_due_mode' => 'fixed',
        'student_challan_fixed_due_on' => '2026-09-20',
    ]);

    $student = LawTestData::studentSectionA(1);
    $enrollment = $student->currentEnrollment
        ?? $student->enrollments()->where('status', 'active')->orderByDesc('id')->firstOrFail();
    $studentUser = User::factory()->student()->create([
        'email' => 'challan-student-fixed@example.test',
        'name' => $student->full_name,
    ]);
    $student->update(['user_id' => $studentUser->id]);

    FeeCharge::query()->create([
        'institute_id' => (int) $student->institute_id,
        'student_id' => (int) $student->id,
        'enrollment_id' => (int) $enrollment->id,
        'batch_id' => (int) $enrollment->batch_id,
        'source' => 'semester_installment',
        'title' => 'Semester tuition – Installment 1',
        'due_on' => now()->toDateString(),
        'amount' => '5000.00',
        'paid_amount' => 0,
        'status' => 'open',
        'meta' => ['installment_index' => 0],
    ]);

    $this->actingAs($studentUser, 'student')
        ->get(route('student.challan'))
        ->assertOk()
        ->assertSee('20 Sep 2026', false)
        ->assertSee('Set by the office', false)
        ->assertDontSee('type="date"', false);

    $this->actingAs($studentUser, 'student')
        ->post(route('student.challan.print'), [
            'installment' => 1,
            'due_on' => '2026-01-01',
        ])
        ->assertOk()
        ->assertViewHas('print', function (array $print): bool {
            return $print['due_on'] !== null
                && $print['due_on']->toDateString() === '2026-09-20';
        });

    $this->actingAs($studentUser, 'student')
        ->post(route('student.challan.download'), [
            'installment' => 1,
            'due_on' => '2026-01-01',
        ])
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');
});

test('admin challans page is unchanged by student challan settings', function () {
    $admin = User::query()->where('role', 'admin')->firstOrFail();
    Institute::query()->firstOrFail()->update([
        'student_challan_due_mode' => 'fixed',
        'student_challan_fixed_due_on' => '2026-09-20',
    ]);

    $this->actingAs($admin)
        ->get(route('fees.challans'))
        ->assertOk()
        ->assertSee('Individual student challan', false)
        ->assertSee('name="due_on"', false);
});
