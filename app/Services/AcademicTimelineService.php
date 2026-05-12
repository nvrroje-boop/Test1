<?php

namespace App\Services;

use App\Models\ClearancePeriod;
use App\Models\Semester;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class AcademicTimelineService
{
    public function getActiveSemester(?CarbonImmutable $referenceDate = null): ?Semester
    {
        // 1. Check for a manually activated semester first
        $active = Semester::query()
            ->where('is_active', true)
            ->first();

        if ($active !== null) {
            return $active;
        }

        // 2. If none is manually active, fall back to the one covering the reference date
        $reference = $referenceDate ?? CarbonImmutable::now();
        return $this->syncActiveSemester($reference);
    }

    public function syncActiveSemester(?CarbonImmutable $referenceDate = null): ?Semester
    {
        $reference = $referenceDate ?? CarbonImmutable::now();

        $current = Semester::query()
            ->whereDate('start_date', '<=', $reference->toDateString())
            ->whereDate('end_date', '>=', $reference->toDateString())
            ->orderByDesc('start_date')
            ->first();

        DB::transaction(function () use ($current): void {
            Semester::query()->where('is_active', true)->update(['is_active' => false]);

            if ($current !== null) {
                $current->forceFill(['is_active' => true])->save();
            }
        });

        return $current?->fresh();
    }

    public function isClearanceMode(?Semester $semester = null, ?CarbonImmutable $referenceDate = null): bool
    {
        $currentSemester = $semester ?? $this->getActiveSemester($referenceDate);

        if ($currentSemester === null) {
            return false;
        }

        $reference = ($referenceDate ?? CarbonImmutable::now())->startOfDay();

        return ClearancePeriod::query()
            ->where('semester_id', $currentSemester->id)
            ->where('start_date', '<=', $reference)
            ->where('end_date', '>=', $reference)
            ->exists();
    }

    public function defaultSemesterForEventDate(string $eventDate): ?Semester
    {
        return Semester::query()
            ->whereDate('start_date', '<=', $eventDate)
            ->whereDate('end_date', '>=', $eventDate)
            ->orderByDesc('start_date')
            ->first();
    }

    private function coversDate(Semester $semester, CarbonImmutable $reference): bool
    {
        return $semester->start_date !== null
            && $semester->end_date !== null
            && $semester->start_date->startOfDay() <= $reference->startOfDay()
            && $semester->end_date->endOfDay() >= $reference->startOfDay();
    }
}
