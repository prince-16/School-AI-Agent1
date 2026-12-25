<?php

namespace App\Support;

use App\Exceptions\SchoolRuleException;
use App\Models\School;
use Carbon\CarbonImmutable;

class FeePeriod
{
    /**
     * @return array{starts_on: string, ends_on: string, label: string}
     */
    public static function resolve(School $school, ?string $period): array
    {
        $today = CarbonImmutable::now($school->timezone)->startOfDay();
        $period = strtolower(trim((string) $period));

        if ($period === '' || in_array($period, ['this month', 'is mahine', 'current month'], true)) {
            return self::month($today, 'this month');
        }

        if (in_array($period, ['last month', 'pichhle mahine', 'pichle mahine'], true)) {
            return self::month($today->subMonthNoOverflow(), 'last month');
        }

        if (preg_match('/^\d{4}-\d{2}$/', $period) === 1) {
            $month = CarbonImmutable::createFromFormat('Y-m-d', $period.'-01', $school->timezone);

            if ($month === false) {
                throw new SchoolRuleException('I could not read that month.');
            }

            return self::month($month, $month->format('F Y'));
        }

        $months = [
            'january' => 1, 'february' => 2, 'march' => 3, 'april' => 4,
            'may' => 5, 'june' => 6, 'july' => 7, 'august' => 8,
            'september' => 9, 'october' => 10, 'november' => 11, 'december' => 12,
        ];

        if (isset($months[$period])) {
            $month = $today->month($months[$period]);

            if ($month->greaterThan($today)) {
                $month = $month->subYear();
            }

            return self::month($month, $month->format('F Y'));
        }

        throw new SchoolRuleException('I could not read that month.');
    }

    /**
     * @return array{starts_on: string, ends_on: string, label: string}
     */
    private static function month(CarbonImmutable $month, string $label): array
    {
        return [
            'starts_on' => $month->startOfMonth()->toDateString(),
            'ends_on' => $month->endOfMonth()->toDateString(),
            'label' => $label,
        ];
    }
}
