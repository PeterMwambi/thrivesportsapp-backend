<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Validation\ValidationException;

class Coach extends Model
{
    use HasFactory;
    use SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'firstname',
        'lastname',
        'phone_number',
        'gender',
    ];

    /**
     * Get the user account associated with the coach.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the groups assigned to the coach.
     */
    public function groups(): BelongsToMany
    {
        return $this->belongsToMany(Group::class)
            ->withTimestamps();
    }

    /**
     * Get session plans created by the coach.
     */
    public function sessionPlans(): HasMany
    {
        return $this->hasMany(SessionPlan::class);
    }

    /**
     * Get coaches for select options.
     */
    public function scopeForOptions(Builder $query): Builder
    {
        return $query
            ->select('id', 'firstname', 'lastname')
            ->orderBy('firstname')
            ->orderBy('lastname');
    }

    /**
     * Prevent deletion of the main administrator's coach profile.
     */
    protected static function booted(): void
    {
        static::deleting(function (Coach $coach) {
            $isMainAdministrator = $coach->user()
                ->withTrashed()
                ->where('email', User::MAIN_ADMIN_EMAIL)
                ->exists();

            if ($isMainAdministrator) {
                throw ValidationException::withMessages([
                    'coach' => 'The main administrator profile cannot be deleted.',
                ]);
            }
        });
    }
}
