<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Support\StaffPermissions;
use App\Support\StoredPublicPath;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'name',
    'email',
    'password',
    'portal_password',
    'role',
    'permissions',
    'picture_path',
    'date_of_joining',
    'gender',
    'phone',
    'father_name',
    'cnic',
    'date_of_birth',
    'teacher_academic_info',
    'resigned_at',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'permissions' => 'array',
            'date_of_joining' => 'date',
            'date_of_birth' => 'date',
            'teacher_academic_info' => 'array',
            'resigned_at' => 'datetime',
        ];
    }

    public function hasResigned(): bool
    {
        return $this->resigned_at !== null;
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isAssistant(): bool
    {
        return $this->role === 'assistant';
    }

    public function isLibrarian(): bool
    {
        return $this->role === 'librarian';
    }

    public function isStaff(): bool
    {
        return $this->isAdmin() || $this->isAssistant() || $this->isLibrarian();
    }

    public function isTeacher(): bool
    {
        return $this->role === 'teacher';
    }

    public function isStudent(): bool
    {
        return $this->role === 'student';
    }

    public function hasStaffPermission(string $permission): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        if (! $this->isAssistant()) {
            return false;
        }

        $granted = $this->permissions ?? [];

        return in_array($permission, $granted, true);
    }

    public function canAccessRoute(?string $routeName): bool
    {
        return StaffPermissions::userCanAccessRoute($this, $routeName);
    }

    /** Public URL for profile photo (disk `public`), or null. */
    public function picturePublicUrl(): ?string
    {
        return StoredPublicPath::url($this->picture_path);
    }

    /**
     * Avatar for header/UI: user photo, or linked student registration photo for students.
     */
    public function avatarPublicUrl(): ?string
    {
        $fromUser = $this->picturePublicUrl();
        if ($fromUser !== null) {
            return $fromUser;
        }

        if (! $this->isStudent()) {
            return null;
        }

        $student = Student::query()->where('user_id', $this->id)->first();

        return $student?->picturePublicUrl();
    }
}
