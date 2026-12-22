<?php

namespace App\Policies;

use App\Enums\SchoolPermission;
use App\Models\FeeAssignment;
use App\Models\User;
use App\Services\SchoolContext;

class FeeAssignmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasSchoolPermission(SchoolPermission::FeesView);
    }

    public function view(User $user, FeeAssignment $assignment): bool
    {
        return $this->viewAny($user) && app(SchoolContext::class)->id() === $assignment->school_id;
    }

    public function create(User $user): bool
    {
        return $user->hasSchoolPermission(SchoolPermission::FeesManage);
    }
}
