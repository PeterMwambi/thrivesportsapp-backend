<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Builder;

class Student extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'school_id',
        'group_id',
        'first_name',
        'last_name',
        'gender',
        'grade',
        'date_of_birth',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
        ];
    }

    /**
     * Get the school the student belongs to.
     */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    /**
     * Get the group the student is registered in.
     */
    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    /**
     * Get students for select options.
     */
    public function scopeForOptions(
        Builder $query,
        ?int $groupId = null
    ): Builder {
        return $query
            ->select('id', 'first_name', 'last_name')
            ->when(
                $groupId,
                fn(Builder $query) => $query->where('group_id', $groupId)
            )
            ->orderBy('first_name')
            ->orderBy('last_name');
    }
}
