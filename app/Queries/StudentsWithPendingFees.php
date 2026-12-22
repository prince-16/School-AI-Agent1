<?php

namespace App\Queries;

use App\Models\FeeAssignment;
use App\Models\Student;

class StudentsWithPendingFees
{
    /**
     * @return list<array{student_id: int, name: string, admission_number: string, pending_paise: int}>
     */
    public function forYear(?int $academicYearId): array
    {
        if ($academicYearId === null) {
            return [];
        }

        $assignments = FeeAssignment::query()
            ->with(['student', 'allocations'])
            ->where('academic_year_id', $academicYearId)
            ->orderBy('student_id')
            ->orderBy('id')
            ->get();

        $pendingByStudent = [];

        foreach ($assignments as $assignment) {
            $paid = 0;

            foreach ($assignment->allocations as $allocation) {
                $paid += $allocation->amount_paise;
            }

            $pending = $assignment->amount_paise - $paid;

            if ($pending < 1) {
                continue;
            }

            $studentId = $assignment->student_id;
            $pendingByStudent[$studentId] ??= [
                'student' => $assignment->student,
                'pending_paise' => 0,
            ];
            $pendingByStudent[$studentId]['pending_paise'] += $pending;
        }

        $rows = [];

        foreach ($pendingByStudent as $studentId => $row) {
            /** @var Student $student */
            $student = $row['student'];
            $rows[] = [
                'student_id' => $studentId,
                'name' => $student->fullName(),
                'admission_number' => $student->admission_number,
                'pending_paise' => $row['pending_paise'],
            ];
        }

        usort($rows, fn (array $left, array $right): int => [$left['name'], $left['student_id']] <=> [$right['name'], $right['student_id']]);

        return $rows;
    }

    public function pendingTotal(?int $academicYearId): int
    {
        $total = 0;

        foreach ($this->forYear($academicYearId) as $row) {
            $total += $row['pending_paise'];
        }

        return $total;
    }
}
