<?php

namespace App\Contracts;

use App\Enums\SchoolPermission;
use App\Models\User;

interface SchoolTool
{
    public function name(): string;

    public function description(): string;

    /**
     * @return array<string, mixed>
     */
    public function parameters(): array;

    public function permission(): SchoolPermission;

    public function allowed(User $user): bool;

    /**
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     */
    public function handle(array $arguments): array;
}
