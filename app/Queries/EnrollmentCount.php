<?php

namespace App\Queries;

use App\Enums\EnrollmentStatus;
use App\Models\Enrollment;

class EnrollmentCount
{
    public function forYear(?int $academicYearId): int
    {
        if ($academicYearId === null) {
            return 0;
        }

        $count = 0;

        $enrollments = Enrollment::query()
            ->where('academic_year_id', $academicYearId)
            ->where('status', EnrollmentStatus::Enrolled)
            ->orderBy('id')
            ->get(['id']);

        foreach ($enrollments as $enrollment) {
            $count++;
        }

        return $count;
    }
}
