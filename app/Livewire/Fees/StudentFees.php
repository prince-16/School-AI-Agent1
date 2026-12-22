<?php

namespace App\Livewire\Fees;

use App\Actions\Fees\RecordPayment;
use App\Enums\PaymentMethod;
use App\Exceptions\SchoolRuleException;
use App\Models\FeeHead;
use App\Models\Payment;
use App\Models\Student;
use App\Queries\StudentFeeSummary;
use App\Services\SchoolContext;
use App\Support\Money;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Student fees')]
class StudentFees extends Component
{
    public Student $student;

    public string $payment_amount = '';

    public string $paid_on = '';

    public string $method = 'cash';

    public string $reference = '';

    public ?string $statusMessage = null;

    public function mount(Student $student): void
    {
        $this->authorize('viewAny', FeeHead::class);
        $this->authorize('view', $student);
        $this->student = $student;
        $this->paid_on = now(app(SchoolContext::class)->school()?->timezone)->toDateString();
    }

    public function recordPayment(RecordPayment $record): void
    {
        $this->authorize('create', Payment::class);
        $this->statusMessage = null;

        $validated = $this->validate([
            'payment_amount' => ['required', 'string', 'max:20'],
            'paid_on' => ['required', 'date'],
            'method' => ['required', Rule::enum(PaymentMethod::class)],
            'reference' => ['nullable', 'string', 'max:80'],
        ]);

        try {
            $record->handle(app(SchoolContext::class)->school(), [
                'student_id' => $this->student->id,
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

        $this->reset('payment_amount', 'reference');
        $this->statusMessage = 'Payment recorded.';
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'payment_amount' => 'amount',
            'paid_on' => 'paid on date',
        ];
    }

    public function render(StudentFeeSummary $summary)
    {
        $school = app(SchoolContext::class)->school();
        $fees = $summary->forStudent($this->student, $school?->current_academic_year_id);

        return view('livewire.fees.student-fees', [
            'fees' => $fees,
            'assigned' => Money::format($fees['assigned_paise']),
            'paid' => Money::format($fees['paid_paise']),
            'pending' => Money::format($fees['pending_paise']),
            'methods' => PaymentMethod::cases(),
            'currentYear' => $school?->currentAcademicYear,
        ]);
    }
}
