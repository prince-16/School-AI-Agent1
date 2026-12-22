<?php

namespace Database\Factories;

use App\Models\FeeAssignment;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PaymentAllocation>
 */
class PaymentAllocationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'amount_paise' => 500000,
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (PaymentAllocation $allocation): void {
            if ($allocation->school_id && $allocation->payment_id && $allocation->fee_assignment_id) {
                return;
            }

            $assignment = FeeAssignment::factory()->create();
            $payment = Payment::factory()->create([
                'school_id' => $assignment->school_id,
                'student_id' => $assignment->student_id,
                'amount_paise' => $allocation->amount_paise,
            ]);

            $allocation->school_id = $assignment->school_id;
            $allocation->payment_id = $payment->id;
            $allocation->fee_assignment_id = $assignment->id;
        });
    }
}
