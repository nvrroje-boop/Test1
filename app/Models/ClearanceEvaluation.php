<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClearanceEvaluation extends Model
{
    use HasFactory;

    public const STATUS_CLEARED = 'cleared';
    public const STATUS_NOT_CLEARED = 'not_cleared';
    public const STATUS_FOR_REVIEW = 'for_review';

    protected $fillable = [
        'user_id',
        'semester_id',
        'status',
        'required_events',
        'present_count',
        'absence_count',
        'attendance_rate',
        'penalty_status',
        'clearance_mode',
        'meta',
        'evaluated_at',
    ];

    protected function casts(): array
    {
        return [
            'required_events' => 'integer',
            'present_count' => 'integer',
            'absence_count' => 'integer',
            'clearance_mode' => 'boolean',
            'meta' => 'array',
            'evaluated_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }
}

