<?php

namespace App\Services;

use App\Models\User;

class StudentNumberService
{
    public function generate(?int $year = null): string
    {
        $year ??= now()->year;

        $lastStudent = User::withTrashed()
            ->where('student_number', 'like', $year.'-%-N')
            ->orderByDesc('student_number')
            ->lockForUpdate()
            ->first();

        $nextNumber = 1;
        if ($lastStudent?->student_number) {
            $parts = explode('-', (string) $lastStudent->student_number);
            $nextNumber = ((int) ($parts[1] ?? 0)) + 1;
        }

        while (true) {
            $candidateNumber = sprintf('%s-%05d-N', $year, $nextNumber);

            if (! User::withTrashed()->where('student_number', $candidateNumber)->exists()) {
                return $candidateNumber;
            }

            $nextNumber++;

            if ($nextNumber > 99999) {
                throw new \RuntimeException('Unable to generate a unique student number.');
            }
        }
    }
}
