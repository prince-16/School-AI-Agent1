<?php

namespace App\Queries;

use App\Models\Payment;
use App\Models\School;

class FeeCollection
{
    public function between(string $startsOn, string $endsOn): int
    {
        $total = 0;

        $payments = Payment::query()
            ->whereDate('paid_on', '>=', $startsOn)
            ->whereDate('paid_on', '<=', $endsOn)
            ->orderBy('id')
            ->get(['id', 'amount_paise']);

        foreach ($payments as $payment) {
            $total += $payment->amount_paise;
        }

        return $total;
    }

    public function thisMonth(School $school): int
    {
        $today = now($school->timezone);

        return $this->between(
            $today->copy()->startOfMonth()->toDateString(),
            $today->copy()->endOfMonth()->toDateString(),
        );
    }
}
