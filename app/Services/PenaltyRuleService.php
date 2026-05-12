<?php

namespace App\Services;

use App\Models\PenaltyRule;
use App\Models\Semester;

class PenaltyRuleService
{
    public function resolveForAbsences(int $absenceCount, ?Semester $semester): ?PenaltyRule
    {
        if ($absenceCount <= 0) {
            return null;
        }

        $semesterId = $semester?->id;

        return PenaltyRule::query()
            ->where('is_active', true)
            ->where('min_absences', '<=', $absenceCount)
            ->where('max_absences', '>=', $absenceCount)
            ->where(function ($query) use ($semesterId): void {
                if ($semesterId !== null) {
                    $query
                        ->where('semester_id', $semesterId)
                        ->orWhereNull('semester_id');
                } else {
                    $query->whereNull('semester_id');
                }
            })
            ->orderByRaw('CASE WHEN semester_id IS NULL THEN 1 ELSE 0 END')
            ->orderBy('min_absences')
            ->first();
    }
}
