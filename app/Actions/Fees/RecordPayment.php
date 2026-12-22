<?php

namespace App\Actions\Fees;

use App\Enums\PaymentMethod;
use App\Exceptions\SchoolRuleException;
use App\Models\FeeAssignment;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\School;
use App\Models\Student;
use App\Services\SchoolContext;
use Illuminate\Support\Facades\DB;

class RecordPayment
{
    /**
     * @param  array{student_id: int, amount_paise: int, paid_on: string, method: string, reference?: string|null, recorded_by_user_id?: int|null}  $attributes
     */
    public function handle(School $school, array $attributes): Payment
    {
        return app(SchoolContext::class)->forSchool($school, function () use ($school, $attributes): Payment {
            $school->refresh();
            $yearId = $school->current_academic_year_id;

            if ($yearId === null) {
                throw new SchoolRuleException('Set a current academic year before recording a payment.');
            }

            if ($attributes['amount_paise'] < 1) {
                throw new SchoolRuleException('The amount must be greater than zero.');
            }

            $method = PaymentMethod::tryFrom($attributes['method']);

            if ($method === null) {
                throw new SchoolRuleException('Choose a payment method.');
            }

            $today = now($school->timezone)->toDateString();

            if ($attributes['paid_on'] > $today) {
                throw new SchoolRuleException('The paid on date cannot be in the future.');
            }

            $student = Student::query()->find($attributes['student_id']);

            if ($student === null) {
                throw new SchoolRuleException('Choose a student.');
            }

            return DB::transaction(function () use ($school, $student, $yearId, $attributes, $method): Payment {
                $assignments = FeeAssignment::query()
                    ->where('student_id', $student->id)
                    ->where('academic_year_id', $yearId)
                    ->orderBy('due_on')
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                $paidByAssignment = [];

                foreach (PaymentAllocation::query()->whereIn('fee_assignment_id', $assignments->pluck('id'))->get() as $allocation) {
                    $paidByAssignment[$allocation->fee_assignment_id] = ($paidByAssignment[$allocation->fee_assignment_id] ?? 0) + $allocation->amount_paise;
                }

                $pendingTotal = 0;

                foreach ($assignments as $assignment) {
                    $pendingTotal += max(0, $assignment->amount_paise - ($paidByAssignment[$assignment->id] ?? 0));
                }

                if ($pendingTotal === 0) {
                    throw new SchoolRuleException('This student has no pending fee.');
                }

                if ($attributes['amount_paise'] > $pendingTotal) {
                    throw new SchoolRuleException('This payment is more than the pending fee.');
                }

                $payment = new Payment;
                $payment->school_id = $school->id;
                $payment->student_id = $student->id;
                $payment->receipt_number = $this->nextReceiptNumber();
                $payment->amount_paise = $attributes['amount_paise'];
                $payment->paid_on = $attributes['paid_on'];
                $payment->method = $method;
                $payment->reference = $attributes['reference'] ?? null;
                $payment->recorded_by_user_id = $attributes['recorded_by_user_id'] ?? null;
                $payment->save();

                $remaining = $attributes['amount_paise'];

                foreach ($assignments as $assignment) {
                    if ($remaining === 0) {
                        break;
                    }

                    $pending = $assignment->amount_paise - ($paidByAssignment[$assignment->id] ?? 0);

                    if ($pending < 1) {
                        continue;
                    }

                    $applied = min($remaining, $pending);
                    $allocation = new PaymentAllocation;
                    $allocation->school_id = $school->id;
                    $allocation->payment_id = $payment->id;
                    $allocation->fee_assignment_id = $assignment->id;
                    $allocation->amount_paise = $applied;
                    $allocation->save();

                    $remaining -= $applied;
                }

                return $payment->refresh();
            });
        });
    }

    private function nextReceiptNumber(): string
    {
        $next = Payment::query()->count() + 1;

        return 'RCP-'.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
}
