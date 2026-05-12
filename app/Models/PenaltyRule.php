<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PenaltyRule extends Model
{
    use HasFactory;

    protected $fillable = [
        'semester_id',
        'min_absences',
        'max_absences',
        'severity_level',
        'penalty_description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'min_absences' => 'integer',
            'max_absences' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }
}
