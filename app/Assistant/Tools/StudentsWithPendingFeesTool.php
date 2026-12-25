<?php

namespace App\Assistant\Tools;

use App\Contracts\SchoolTool;
use App\Enums\SchoolPermission;
use App\Models\User;
use App\Queries\StudentsWithPendingFees;
use App\Services\SchoolContext;
use App\Support\Money;

class StudentsWithPendingFeesTool implements SchoolTool
{
    public function __construct(private StudentsWithPendingFees $pendingFees) {}

    public function name(): string
    {
        return 'studentsWithPendingFees';
    }

    public function description(): string
    {
        return 'List students in the current academic year whose pending fee is above zero.';
    }

    public function parameters(): array
    {
        return [
            'type' => 'object',
            'properties' => new \stdClass,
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
        $rows = [];

        foreach ($this->pendingFees->forYear($school?->current_academic_year_id) as $row) {
            $rows[] = [
                'name' => $row['name'],
                'admission_number' => $row['admission_number'],
                'pending' => Money::format($row['pending_paise']),
                'pending_paise' => $row['pending_paise'],
            ];
        }

        return [
            'academic_year' => $school?->currentAcademicYear?->name,
            'count' => count($rows),
            'students' => $rows,
        ];
    }
}
