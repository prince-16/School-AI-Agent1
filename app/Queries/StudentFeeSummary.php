<?php

namespace App\Queries;

use App\Models\FeeAssignment;
use App\Models\Payment;
use App\Models\Student;

class StudentFeeSummary
{
    /**
     * @return array{
     *     assigned_paise: int,
     *     paid_paise: int,
     *     pending_paise: int,
     *     assignments: list<array{id: int, fee_head: string, amount_paise: int, paid_paise: int, pending_paise: int, due_on: string|null}>,
     *     payments: list<array{id: int, receipt_number: string, amount_paise: int, paid_on: string, method: string, reference: string|null}>
     * }
     */
    public function forStudent(Student $student, ?int $academicYearId): array
    {
        if ($academicYearId === null) {
            return [
                'assigned_paise' => 0,
                'paid_paise' => 0,
                'pending_paise' => 0,
                'assignments' => [],
                'payments' => [],
            ];
        }

        $assignments = FeeAssignment::query()
            ->with(['feeHead', 'allocations'])
            ->where('student_id', $student->id)
            ->where('academic_year_id', $academicYearId)
            ->orderBy('due_on')
            ->orderBy('id')
            ->get();

        $assigned = 0;
        $paid = 0;
        $rows = [];

        foreach ($assignments as $assignment) {
            $assignmentPaid = 0;

            foreach ($assignment->allocations as $allocation) {
                $assignmentPaid += $allocation->amount_paise;
            }

            $assigned += $assignment->amount_paise;
            $paid += $assignmentPaid;
            $rows[] = [
                'id' => $assignment->id,
                'fee_head' => $assignment->feeHead->name,
                'amount_paise' => $assignment->amount_paise,
                'paid_paise' => $assignmentPaid,
                'pending_paise' => $assignment->amount_paise - $assignmentPaid,
                'due_on' => $assignment->due_on?->toDateString(),
            ];
        }

        $payments = [];

        foreach (Payment::query()->where('student_id', $student->id)->orderByDesc('paid_on')->orderByDesc('id')->get() as $payment) {
            $payments[] = [
                'id' => $payment->id,
                'receipt_number' => $payment->receipt_number,
                'amount_paise' => $payment->amount_paise,
                'paid_on' => $payment->paid_on->toDateString(),
                'method' => $payment->method->label(),
                'reference' => $payment->reference,
            ];
        }

        return [
            'assigned_paise' => $assigned,
            'paid_paise' => $paid,
            'pending_paise' => $assigned - $paid,
            'assignments' => $rows,
            'payments' => $payments,
        ];
    }
}
