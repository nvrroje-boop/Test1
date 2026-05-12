<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Semester extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'start_date',
        'end_date',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }

    public function clearancePeriods(): HasMany
    {
        return $this->hasMany(ClearancePeriod::class);
    }

    public function penaltyRules(): HasMany
    {
        return $this->hasMany(PenaltyRule::class);
    }

    public function penaltyCompliances(): HasMany
    {
        return $this->hasMany(PenaltyCompliance::class);
    }
}
