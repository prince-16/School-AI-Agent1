<?php

namespace App\Assistant;

use App\Assistant\Tools\EnrollmentCountTool;
use App\Assistant\Tools\FeeCollectionTool;
use App\Assistant\Tools\StudentFeeSummaryTool;
use App\Assistant\Tools\StudentsWithPendingFeesTool;
use App\Contracts\SchoolTool;
use App\Models\User;

class SchoolToolRegistry
{
    /**
     * @return list<SchoolTool>
     */
    public function all(): array
    {
        return [
            app(StudentFeeSummaryTool::class),
            app(StudentsWithPendingFeesTool::class),
            app(FeeCollectionTool::class),
            app(EnrollmentCountTool::class),
        ];
    }

    /**
     * @return list<SchoolTool>
     */
    public function allowedFor(User $user): array
    {
        return array_values(array_filter(
            $this->all(),
            fn (SchoolTool $tool): bool => $tool->allowed($user),
        ));
    }

    public function find(string $name): ?SchoolTool
    {
        foreach ($this->all() as $tool) {
            if ($tool->name() === $name) {
                return $tool;
            }
        }

        return null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function definitionsFor(User $user): array
    {
        $definitions = [];

        foreach ($this->allowedFor($user) as $tool) {
            $definitions[] = [
                'type' => 'function',
                'function' => [
                    'name' => $tool->name(),
                    'description' => $tool->description(),
                    'parameters' => $tool->parameters(),
                ],
            ];
        }

        return $definitions;
    }
}
