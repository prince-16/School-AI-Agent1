<?php

namespace App\Livewire\Fees;

use App\Actions\Fees\AssignFee;
use App\Actions\Fees\RecordPayment;
use App\Actions\Fees\SaveFeeHead;
use App\Enums\EnrollmentStatus;
use App\Enums\PaymentMethod;
use App\Exceptions\SchoolRuleException;
use App\Models\Enrollment;
use App\Models\FeeAssignment;
use App\Models\FeeHead;
use App\Models\Payment;
use App\Queries\FeeCollection;
use App\Queries\StudentsWithPendingFees;
use App\Services\SchoolContext;
use App\Support\Money;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Fees')]
class FeeIndex extends Component
{
    public string $fee_head_name = '';

    public string $student_id = '';

    public string $fee_head_id = '';

    public string $amount = '';

    public string $due_on = '';

    public string $payment_student_id = '';

    public string $payment_amount = '';

    public string $paid_on = '';

    public string $method = 'cash';

    public string $reference = '';

    public ?string $statusMessage = null;

    public function mount(): void
    {
        $this->authorize('viewAny', FeeHead::class);
        $this->paid_on = now(app(SchoolContext::class)->school()?->timezone)->toDateString();
    }

    public function saveHead(SaveFeeHead $save): void
    {
        $this->authorize('create', FeeHead::class);
        $this->statusMessage = null;

        $validated = $this->validate([
            'fee_head_name' => ['required', 'string', 'max:80'],
        ]);

        try {
            $save->handle(app(SchoolContext::class)->school(), [
                'name' => $validated['fee_head_name'],
            ]);
        } catch (SchoolRuleException $exception) {
            throw ValidationException::withMessages([
                'fee_head_name' => $exception->getMessage(),
            ]);
        }

        $this->reset('fee_head_name');
        $this->statusMessage = 'Fee head saved.';
    }

    public function assign(AssignFee $assign): void
    {
        $this->authorize('create', FeeAssignment::class);
        $this->statusMessage = null;

        $validated = $this->validate([
            'student_id' => ['required', 'integer'],
            'fee_head_id' => ['required', 'integer'],
            'amount' => ['required', 'string', 'max:20'],
            'due_on' => ['nullable', 'date'],
        ]);

        try {
            $assign->handle(app(SchoolContext::class)->school(), [
                'student_id' => (int) $validated['student_id'],
                'fee_head_id' => (int) $validated['fee_head_id'],
                'amount_paise' => Money::paiseFromRupees($validated['amount']),
                'due_on' => $validated['due_on'] ?? null,
            ]);
        } catch (SchoolRuleException $exception) {
            throw ValidationException::withMessages([
                'amount' => $exception->getMessage(),
            ]);
        }

        $this->reset('student_id', 'fee_head_id', 'amount', 'due_on');
        $this->statusMessage = 'Fee assigned.';
    }

    public function recordPayment(RecordPayment $record): void
    {
        $this->authorize('create', Payment::class);
        $this->statusMessage = null;

        $validated = $this->validate([
            'payment_student_id' => ['required', 'integer'],
            'payment_amount' => ['required', 'string', 'max:20'],
            'paid_on' => ['required', 'date'],
            'method' => ['required', Rule::enum(PaymentMethod::class)],
            'reference' => ['nullable', 'string', 'max:80'],
        ]);

        try {
            $record->handle(app(SchoolContext::class)->school(), [
                'student_id' => (int) $validated['payment_student_id'],
                'amount_paise' => Money::paiseFromRupees($validated['payment_amount']),
                'paid_on' => $validated['paid_on'],
                'method' => $validated['method'],
                'reference' => $validated['reference'] ?? null,
                'recorded_by_user_id' => auth()->id(),
            ]);
        } catch (SchoolRuleException $exception) {
            throw ValidationException::withMessages([
                'payment_amount' => $exception->getMessage(),
            ]);
        }

        $this->reset('payment_student_id', 'payment_amount', 'reference');
        $this->paid_on = now(app(SchoolContext::class)->school()?->timezone)->toDateString();
        $this->method = PaymentMethod::Cash->value;
        $this->statusMessage = 'Payment recorded.';
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'fee_head_name' => 'fee head name',
            'student_id' => 'student',
            'fee_head_id' => 'fee head',
            'due_on' => 'due date',
            'payment_student_id' => 'student',
            'payment_amount' => 'amount',
            'paid_on' => 'paid on date',
        ];
    }

    public function render(StudentsWithPendingFees $pendingFees, FeeCollection $collection)
    {
        $school = app(SchoolContext::class)->school();
        $yearId = $school?->current_academic_year_id;

        $studentIds = Enrollment::query()
            ->where('academic_year_id', $yearId)
            ->where('status', EnrollmentStatus::Enrolled)
            ->pluck('student_id');

        $assignments = FeeAssignment::query()
            ->with(['student', 'feeHead', 'allocations'])
            ->where('academic_year_id', $yearId)
            ->orderBy('id')
            ->get()
            ->map(function (FeeAssignment $assignment): array {
                $paid = 0;

                foreach ($assignment->allocations as $allocation) {
                    $paid += $allocation->amount_paise;
                }

                return [
                    'student' => $assignment->student->fullName(),
                    'fee_head' => $assignment->feeHead->name,
                    'amount' => Money::format($assignment->amount_paise),
                    'pending' => Money::format($assignment->amount_paise - $paid),
                    'due_on' => $assignment->due_on?->toDateString(),
                ];
            });

        return view('livewire.fees.fee-index', [
            'heads' => FeeHead::query()->orderBy('name')->orderBy('id')->get(),
            'students' => $school?->students()->whereIn('id', $studentIds)->orderBy('first_name')->orderBy('last_name')->orderBy('id')->get() ?? collect(),
            'assignments' => $assignments,
            'payments' => Payment::query()->with('student')->orderByDesc('paid_on')->orderByDesc('id')->limit(20)->get(),
            'pendingStudents' => $pendingFees->forYear($yearId),
            'pendingTotal' => Money::format($pendingFees->pendingTotal($yearId)),
            'collectedThisMonth' => $school === null ? Money::format(0) : Money::format($collection->thisMonth($school)),
            'methods' => PaymentMethod::cases(),
            'currentYear' => $school?->currentAcademicYear,
        ]);
    }
}
