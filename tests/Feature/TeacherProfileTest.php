<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeacherProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_teacher_with_profile_fields(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('role', 'admin')->firstOrFail();

        $response = $this->actingAs($admin)->post(route('teachers.store'), [
            'name' => 'Profile Teacher',
            'email' => '',
            'date_of_joining' => '2024-01-15',
            'gender' => 'male',
            'phone' => '03001234567',
            'father_name' => 'Father Name',
            'cnic' => '35202-1234567-1',
            'date_of_birth' => '1990-05-20',
            'academic_info' => [
                [
                    'institute_name' => 'University of Punjab',
                    'degree' => 'LLB',
                    'year' => '2015',
                    'grade_or_marks' => 'A',
                ],
            ],
            'password' => 'secret-pass',
        ]);

        $response->assertRedirect(route('teachers.index'));

        $teacher = User::query()->where('role', 'teacher')->where('name', 'Profile Teacher')->first();
        $this->assertNotNull($teacher);
        $this->assertNull($teacher->email);
        $this->assertSame('03001234567', $teacher->phone);
        $this->assertSame('Father Name', $teacher->father_name);
        $this->assertCount(1, $teacher->teacher_academic_info ?? []);
    }

    public function test_teacher_can_update_own_profile(): void
    {
        $teacher = User::factory()->teacher()->create([
            'name' => 'Self Edit Teacher',
            'phone' => '03001111111',
        ]);

        $this->actingAs($teacher)
            ->put(route('teacher.profile.update'), [
                'email' => 'teacher@example.com',
                'phone' => '03009998888',
                'gender' => 'female',
                'father_name' => 'Updated Father',
                'cnic' => '35202-9999999-9',
                'date_of_joining' => '2023-06-01',
                'date_of_birth' => '1988-01-10',
                'academic_info' => [
                    [
                        'institute_name' => 'Law College',
                        'degree' => 'LLM',
                        'year' => '2018',
                        'grade_or_marks' => 'A',
                    ],
                ],
            ])
            ->assertRedirect(route('teacher.profile'))
            ->assertSessionHasNoErrors();

        $teacher->refresh();
        $this->assertSame('03009998888', $teacher->phone);
        $this->assertSame('female', $teacher->gender);
        $this->assertSame('Updated Father', $teacher->father_name);
        $this->assertSame('teacher@example.com', $teacher->email);
        $this->assertCount(1, $teacher->teacher_academic_info ?? []);
        $this->assertSame('Self Edit Teacher', $teacher->name);
    }

    public function test_teacher_cannot_change_own_name_via_profile_update(): void
    {
        $teacher = User::factory()->teacher()->create(['name' => 'Locked Name Teacher']);

        $this->actingAs($teacher)
            ->put(route('teacher.profile.update'), [
                'name' => 'Hacked Name',
                'phone' => '03001234567',
            ])
            ->assertSessionHasErrors('name');

        $teacher->refresh();
        $this->assertSame('Locked Name Teacher', $teacher->name);
    }

    public function test_admin_can_delete_teacher(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $teacher = User::factory()->teacher()->create(['name' => 'Delete Me Teacher']);

        $this->actingAs($admin)
            ->delete(route('teachers.destroy', $teacher))
            ->assertRedirect(route('teachers.index'));

        $this->assertNull(User::query()->find($teacher->id));
    }

    public function test_admin_can_update_teacher_password_from_list(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $teacher = User::factory()->teacher()->create(['name' => 'Password List Teacher']);

        $this->actingAs($admin)
            ->put(route('teachers.accounts.update', $teacher), [
                'password' => 'new-portal-pass',
            ])
            ->assertRedirect(route('teachers.index'))
            ->assertSessionHas('status');

        $teacher->refresh();
        $this->assertSame('new-portal-pass', $teacher->portal_password);
    }

    public function test_teacher_accounts_page_redirects_to_teachers_list(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('role', 'admin')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('teachers.accounts.index', ['q' => 'Ali']))
            ->assertRedirect(route('teachers.index', ['q' => 'Ali']));
    }
}
