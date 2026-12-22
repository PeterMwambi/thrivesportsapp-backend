<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class SessionPlan extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'coach_id',
        'group_id',
        'topic',
        'objective',
        'category',
        'session_date',
        'start_time',
        'end_time',
        'duration_minutes',
        'location',
        'equipment',
        'activities',
    ];

    /**
     * Get the coach who created the session plan.
     */
    public function coach(): BelongsTo
    {
        return $this->belongsTo(Coach::class)->withTrashed();
    }

    /**
     * Get the group associated with the session plan.
     */
    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    /**
     * Get the attributes that should be cast.
     */
    protected function casts(): array
    {
        return [
            'session_date' => 'date',
            'duration_minutes' => 'integer',
            'equipment' => 'array',
            'activities' => 'array',
        ];
    }
}
