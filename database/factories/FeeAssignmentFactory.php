<?php

namespace Database\Factories;

use App\Models\AcademicYear;
use App\Models\FeeAssignment;
use App\Models\FeeHead;
use App\Models\School;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FeeAssignment>
 */
class FeeAssignmentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'amount_paise' => 1500000,
            'due_on' => '2026-06-30',
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (FeeAssignment $assignment): void {
            if ($assignment->school_id && $assignment->student_id && $assignment->academic_year_id && $assignment->fee_head_id) {
                return;
            }

            $school = School::factory()->create();
            $student = Student::factory()->create(['school_id' => $school->id]);
            $year = AcademicYear::factory()->create(['school_id' => $school->id]);
            $head = FeeHead::factory()->create(['school_id' => $school->id]);

            $assignment->school_id = $school->id;
            $assignment->student_id = $student->id;
            $assignment->academic_year_id = $year->id;
            $assignment->fee_head_id = $head->id;
        });
    }
}
