<?php

namespace App\Policies;

use App\Enums\SchoolPermission;
use App\Models\FeeHead;
use App\Models\User;
use App\Services\SchoolContext;

class FeeHeadPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasSchoolPermission(SchoolPermission::FeesView);
    }

    public function view(User $user, FeeHead $feeHead): bool
    {
        return $this->viewAny($user) && $this->inCurrentSchool($feeHead->school_id);
    }

    public function create(User $user): bool
    {
        return $user->hasSchoolPermission(SchoolPermission::FeesManage);
    }

    private function inCurrentSchool(int $schoolId): bool
    {
        return app(SchoolContext::class)->id() === $schoolId;
    }
}
