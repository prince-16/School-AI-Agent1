<?php

namespace App\Assistant\Tools;

use App\Contracts\SchoolTool;
use App\Enums\SchoolPermission;
use App\Models\User;
use App\Queries\FindStudents;
use App\Queries\StudentFeeSummary;
use App\Services\SchoolContext;
use App\Support\Money;

class StudentFeeSummaryTool implements SchoolTool
{
    public function __construct(
        private FindStudents $findStudents,
        private StudentFeeSummary $summary,
    ) {}

    public function name(): string
    {
        return 'studentFeeSummary';
    }

    public function description(): string
    {
        return 'Return one student fee summary for the current academic year: assigned, paid, and pending amounts. Use the student name or admission number.';
    }

    public function parameters(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'student' => [
                    'type' => 'string',
                    'description' => 'Student name or admission number',
                ],
            ],
            'required' => ['student'],
        ];
    }

    public function permission(): SchoolPermission
    {
        return SchoolPermission::FeesView;
    }

    public function allowed(User $user): bool
    {
        return $user->hasSchoolPermission($this->permission());
    }

    public function handle(array $arguments): array
    {
        $school = app(SchoolContext::class)->school();
        $school?->refresh();
        $matches = $this->findStudents->matching((string) ($arguments['student'] ?? ''));

        if ($matches === []) {
            return [
                'found' => false,
                'message' => 'No student matched that name in this school.',
            ];
        }

        if (count($matches) > 1) {
            $options = [];

            foreach ($matches as $student) {
                $options[] = [
                    'name' => $student->fullName(),
                    'admission_number' => $student->admission_number,
                ];
            }

            return [
                'found' => false,
                'ambiguous' => true,
                'matches' => $options,
            ];
        }

        $student = $matches[0];
        $fees = $this->summary->forStudent($student, $school?->current_academic_year_id);

        return [
            'found' => true,
            'student' => $student->fullName(),
            'admission_number' => $student->admission_number,
            'academic_year' => $school?->currentAcademicYear?->name,
            'assigned' => Money::format($fees['assigned_paise']),
            'paid' => Money::format($fees['paid_paise']),
            'pending' => Money::format($fees['pending_paise']),
            'assigned_paise' => $fees['assigned_paise'],
            'paid_paise' => $fees['paid_paise'],
            'pending_paise' => $fees['pending_paise'],
        ];
    }
}
