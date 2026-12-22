<?php

namespace App\Livewire;

use App\Enums\SchoolPermission;
use App\Queries\FeeCollection;
use App\Queries\StudentsWithPendingFees;
use App\Services\SchoolContext;
use App\Support\Money;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Dashboard')]
class Dashboard extends Component
{
    public function render(StudentsWithPendingFees $pendingFees, FeeCollection $collection)
    {
        $school = app(SchoolContext::class)->school();
        $canViewFees = auth()->user()?->hasSchoolPermission(SchoolPermission::FeesView) ?? false;

        return view('livewire.dashboard', [
            'school' => $school,
            'currentYear' => $school?->currentAcademicYear,
            'memberCount' => $school === null ? 0 : $school->memberships()->count(),
            'yearCount' => $school === null ? 0 : $school->academicYears()->count(),
            'studentCount' => $school === null ? 0 : $school->students()->count(),
            'classCount' => $school === null ? 0 : $school->schoolClasses()->count(),
            'canViewFees' => $canViewFees,
            'pendingFees' => $canViewFees && $school !== null ? Money::format($pendingFees->pendingTotal($school->current_academic_year_id)) : null,
            'collectedThisMonth' => $canViewFees && $school !== null ? Money::format($collection->thisMonth($school)) : null,
        ]);
    }
}
