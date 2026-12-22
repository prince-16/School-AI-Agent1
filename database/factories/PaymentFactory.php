<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Models\Payment;
use App\Models\School;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'receipt_number' => fake()->unique()->bothify('RCP-####'),
            'amount_paise' => 500000,
            'paid_on' => '2026-12-10',
            'method' => PaymentMethod::Cash,
            'reference' => null,
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (Payment $payment): void {
            if ($payment->school_id && $payment->student_id) {
                return;
            }

            $school = School::factory()->create();
            $student = Student::factory()->create(['school_id' => $school->id]);

            $payment->school_id = $school->id;
            $payment->student_id = $student->id;
        });
    }
}
