<?php

namespace App\Actions\Fees;

use App\Enums\EnrollmentStatus;
use App\Exceptions\SchoolRuleException;
use App\Models\Enrollment;
use App\Models\FeeAssignment;
use App\Models\FeeHead;
use App\Models\School;
use App\Models\Student;
use App\Services\SchoolContext;

class AssignFee
{
    /**
     * @param  array{student_id: int, fee_head_id: int, amount_paise: int, due_on?: string|null}  $attributes
     */
    public function handle(School $school, array $attributes): FeeAssignment
    {
        return app(SchoolContext::class)->forSchool($school, function () use ($school, $attributes): FeeAssignment {
            $school->refresh();
            $yearId = $school->current_academic_year_id;

            if ($yearId === null) {
                throw new SchoolRuleException('Set a current academic year before assigning a fee.');
            }

            if ($attributes['amount_paise'] < 1) {
                throw new SchoolRuleException('The amount must be greater than zero.');
            }

            $student = Student::query()->find($attributes['student_id']);

            if ($student === null) {
                throw new SchoolRuleException('Choose a student.');
            }

            $feeHead = FeeHead::query()->find($attributes['fee_head_id']);

            if ($feeHead === null) {
                throw new SchoolRuleException('Choose a fee head.');
            }

            $enrolled = Enrollment::query()
                ->where('student_id', $student->id)
                ->where('academic_year_id', $yearId)
                ->where('status', EnrollmentStatus::Enrolled)
                ->exists();

            if (! $enrolled) {
                throw new SchoolRuleException('Enroll the student before assigning a fee.');
            }

            $alreadyAssigned = FeeAssignment::query()
                ->where('student_id', $student->id)
                ->where('academic_year_id', $yearId)
                ->where('fee_head_id', $feeHead->id)
                ->exists();

            if ($alreadyAssigned) {
                throw new SchoolRuleException('This fee is already assigned to the student for this academic year.');
            }

            $assignment = new FeeAssignment;
            $assignment->school_id = $school->id;
            $assignment->student_id = $student->id;
            $assignment->academic_year_id = $yearId;
            $assignment->fee_head_id = $feeHead->id;
            $assignment->amount_paise = $attributes['amount_paise'];
            $assignment->due_on = filled($attributes['due_on'] ?? null) ? $attributes['due_on'] : null;
            $assignment->save();

            return $assignment->refresh();
        });
    }
}
