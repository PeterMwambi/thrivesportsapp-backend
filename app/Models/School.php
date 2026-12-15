<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class School extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
    ];

    /**
     * Get the groups belonging to the school.
     */
    public function groups(): HasMany
    {
        return $this->hasMany(Group::class);
    }

    /**
     * Get the students registered under the school.
     */
    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }

    /**
     * Get schools for select options.
     */
    public function scopeForOptions(Builder $query): Builder
    {
        return $query
            ->select('id', 'name')
            ->orderBy('name');
    }


    /**
     * Get distinct coaches assigned to groups belonging to the school.
     */
    public function coaches(): BelongsToMany
    {
        return $this->belongsToMany(
            Coach::class,
            'coach_group',
            'group_id',
            'coach_id',
            'id',
            'id',
            'school_coaches'
        )
            ->join('groups', 'groups.id', '=', 'coach_group.group_id')
            ->whereColumn('groups.school_id', 'schools.id')
            ->whereNull('groups.deleted_at')
            ->whereNull('coaches.deleted_at')
            ->distinct();
    }
}
