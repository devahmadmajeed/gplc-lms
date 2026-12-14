<?php

namespace Tests\Feature;

use App\Models\FeeCharge;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\LawTestData;
use Tests\TestCase;

class StudentPermanentDeleteTest extends TestCase
{
    use RefreshDatabase;

    public function test_purge_requires_exact_full_name(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();
        $student = LawTestData::studentSectionA(1);

        $this->actingAs($user)
            ->from(route('students.show', $student))
            ->post(route('students.purge', $student), [
                'purge_confirm' => 'Wrong Name',
            ])
            ->assertRedirect(route('students.show', $student))
            ->assertSessionHasErrors('purge_confirm');

        $this->assertTrue(Student::query()->whereKey($student->id)->exists());
    }

    public function test_purge_from_accounts_redirects_back_to_accounts(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();
        $student = LawTestData::studentSectionA(1);

        $this->actingAs($user)
            ->post(route('students.deactivate', $student))
            ->assertRedirect();

        $this->actingAs($user)
            ->from(route('students.accounts.index'))
            ->post(route('students.purge', $student), [
                'purge_confirm' => $student->full_name,
                '_return' => 'accounts',
            ])
            ->assertRedirect(route('students.accounts.index'))
            ->assertSessionHas('status');

        $this->assertFalse(Student::query()->whereKey($student->id)->exists());
    }

    public function test_purge_from_inactive_index_redirects_back_to_inactive_list(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();
        $student = LawTestData::studentSectionA(1);

        $this->actingAs($user)
            ->post(route('students.deactivate', $student))
            ->assertRedirect();

        $this->actingAs($user)
            ->from(route('students.index', ['status' => 'inactive']))
            ->post(route('students.purge', $student), [
                'purge_confirm' => $student->full_name,
                '_return' => 'index',
                'status' => 'inactive',
            ])
            ->assertRedirect(route('students.index', ['status' => 'inactive']))
            ->assertSessionHas('status');

        $this->assertFalse(Student::query()->whereKey($student->id)->exists());
    }

    public function test_purge_rejects_active_student(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();
        $student = LawTestData::studentSectionA(1);

        $this->actingAs($user)
            ->post(route('students.purge', $student), [
                'purge_confirm' => $student->full_name,
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('purge_confirm');

        $this->assertTrue(Student::query()->whereKey($student->id)->exists());
    }

    public function test_purge_removes_student_and_fee_charges(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();
        $student = LawTestData::studentSectionA(1);
        $studentId = $student->id;

        $this->actingAs($user)
            ->post(route('students.deactivate', $student))
            ->assertRedirect();

        $this->actingAs($user)
            ->post(route('students.purge', $student), [
                'purge_confirm' => $student->full_name,
            ])
            ->assertRedirect(route('students.index'))
            ->assertSessionHas('status');

        $this->assertFalse(Student::query()->whereKey($studentId)->exists());
        $this->assertSame(0, FeeCharge::query()->where('student_id', $studentId)->count());
    }
}
