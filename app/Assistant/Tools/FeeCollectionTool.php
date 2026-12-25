<?php

namespace App\Assistant\Tools;

use App\Contracts\SchoolTool;
use App\Enums\SchoolPermission;
use App\Exceptions\SchoolRuleException;
use App\Models\User;
use App\Queries\FeeCollection;
use App\Services\SchoolContext;
use App\Support\FeePeriod;
use App\Support\Money;

class FeeCollectionTool implements SchoolTool
{
    public function __construct(private FeeCollection $collection) {}

    public function name(): string
    {
        return 'feeCollection';
    }

    public function description(): string
    {
        return 'Return fee payments collected in a month. Period can be this month, last month, a month name, or YYYY-MM.';
    }

    public function parameters(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'period' => [
                    'type' => 'string',
                    'description' => 'this month, last month, a month name, or YYYY-MM',
                ],
            ],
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

        if ($school === null) {
            return ['error' => 'Open a school before asking about fees.'];
        }

        try {
            $period = FeePeriod::resolve($school, isset($arguments['period']) ? (string) $arguments['period'] : null);
        } catch (SchoolRuleException $exception) {
            return ['error' => $exception->getMessage()];
        }

        $paise = $this->collection->between($period['starts_on'], $period['ends_on']);

        return [
            'period' => $period['label'],
            'starts_on' => $period['starts_on'],
            'ends_on' => $period['ends_on'],
            'collected' => Money::format($paise),
            'collected_paise' => $paise,
        ];
    }
}
