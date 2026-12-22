<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceStudent extends Model
{
    use HasFactory;

    protected $fillable = [
        'attendance_list_id',
        'recorded_by',
        'date',
        'students',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'students' => 'array',
        ];
    }

    public function attendanceList(): BelongsTo
    {
        return $this->belongsTo(AttendanceList::class);
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by')
            ->withTrashed();
    }
}
