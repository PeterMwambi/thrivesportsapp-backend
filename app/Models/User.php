<?php

namespace App\Models;

use App\Notifications\ResetPassword;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Validation\ValidationException;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, HasApiTokens, SoftDeletes;

    /**
     * User roles.
     */
    public const ROLE_ADMINISTRATOR = 'administrator';

    public const ROLE_COACH = 'coach';

    public const MAIN_ADMIN_EMAIL = 'admin@thrivesportske.com';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'image_url',
        'must_change_password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'must_change_password' => 'boolean',
        ];
    }

    /**
     * Get the coach profile associated with the user.
     */
    public function coach(): HasOne
    {
        return $this->hasOne(Coach::class);
    }

    /**
     * Get attendance lists created by the user.
     */
    public function attendanceLists(): HasMany
    {
        return $this->hasMany(AttendanceList::class, 'created_by');
    }

    /**
     * Get attendance records recorded by the user.
     */
    public function attendanceRecords(): HasMany
    {
        return $this->hasMany(AttendanceStudent::class, 'recorded_by');
    }

    /**
     * Determine whether the user is an administrator.
     */
    public function isAdministrator(): bool
    {
        return $this->role === self::ROLE_ADMINISTRATOR;
    }

    /**
     * Determine whether the user is a coach.
     */
    public function isCoach(): bool
    {
        return $this->role === self::ROLE_COACH;
    }

    /**
     * Send the password-reset notification.
     */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPassword($token));
    }

    /**
     * Determine whether this is the protected main administrator.
     */
    public function isMainAdministrator(): bool
    {
        return strtolower($this->email) === self::MAIN_ADMIN_EMAIL;
    }

    /**
     * Prevent deletion of the main administrator.
     */
    protected static function booted(): void
    {
        static::deleting(function (User $user) {
            if ($user->isMainAdministrator()) {
                throw ValidationException::withMessages([
                    'user' => 'The main administrator account cannot be deleted.',
                ]);
            }
        });
    }
}
