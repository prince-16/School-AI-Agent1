<?php

namespace App\Policies;

use App\Enums\SchoolPermission;
use App\Models\Payment;
use App\Models\User;
use App\Services\SchoolContext;

class PaymentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasSchoolPermission(SchoolPermission::FeesView);
    }

    public function view(User $user, Payment $payment): bool
    {
        return $this->viewAny($user) && app(SchoolContext::class)->id() === $payment->school_id;
    }

    public function create(User $user): bool
    {
        return $user->hasSchoolPermission(SchoolPermission::FeesManage);
    }
}
