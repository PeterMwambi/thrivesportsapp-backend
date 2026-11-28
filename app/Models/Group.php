<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Group extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'school_id',
        'name',
        'description',
    ];

    /**
     * Get the school that owns the group.
     */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    /**
     * Get the coaches assigned to the group.
     */
    public function coaches(): BelongsToMany
    {
        return $this->belongsToMany(Coach::class)
            ->withTimestamps();
    }

    /**
     * Get the students registered in the group.
     */
    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }

    /**
     * Get the session plans belonging to the group.
     */
    public function sessionPlans(): HasMany
    {
        return $this->hasMany(SessionPlan::class);
    }

    /**
     * Get the attendance lists belonging to the group.
     */
    public function attendanceLists(): HasMany
    {
        return $this->hasMany(AttendanceList::class);
    }
}
