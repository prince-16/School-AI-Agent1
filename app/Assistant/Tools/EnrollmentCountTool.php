<?php

namespace App\Assistant\Tools;

use App\Contracts\SchoolTool;
use App\Enums\SchoolPermission;
use App\Models\User;
use App\Queries\EnrollmentCount;
use App\Services\SchoolContext;

class EnrollmentCountTool implements SchoolTool
{
    public function __construct(private EnrollmentCount $enrollmentCount) {}

    public function name(): string
    {
        return 'enrollmentCount';
    }

    public function description(): string
    {
        return 'Count students enrolled in the current academic year.';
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
        return SchoolPermission::StudentsView;
    }

    public function allowed(User $user): bool
    {
        return $user->hasSchoolPermission($this->permission());
    }

    public function handle(array $arguments): array
    {
        $school = app(SchoolContext::class)->school();
        $school?->refresh();

        return [
            'academic_year' => $school?->currentAcademicYear?->name,
            'enrolled' => $this->enrollmentCount->forYear($school?->current_academic_year_id),
        ];
    }
}
