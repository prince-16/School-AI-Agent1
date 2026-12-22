<?php

namespace Tests\Feature;

use App\Actions\Fees\AssignFee;
use App\Actions\Fees\RecordPayment;
use App\Enums\SchoolRole;
use App\Exceptions\SchoolRuleException;
use App\Livewire\Fees\FeeIndex;
use App\Livewire\Fees\StudentFees;
use App\Models\AcademicYear;
use App\Models\Enrollment;
use App\Models\FeeAssignment;
use App\Models\FeeHead;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use App\Queries\FeeCollection;
use App\Queries\StudentFeeSummary;
use App\Queries\StudentsWithPendingFees;
use App\Services\SchoolContext;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\InteractsWithSchools;
use Tests\TestCase;

class FeeTest extends TestCase
{
    use InteractsWithSchools, RefreshDatabase;

    public function test_rupees_convert_to_paise_without_using_a_float(): void
    {
        $this->assertSame(150050, Money::paiseFromRupees('1500.50'));
        $this->assertSame(150000, Money::paiseFromRupees('1,500'));
        $this->assertSame('₹1,500.50', Money::format(150050));
        $this->assertSame('₹15,000.00', Money::format(1500000));
    }

    public function test_an_empty_fee_head_form_requires_a_name(): void
    {
        [$school, $admin] = $this->schoolAdmin();
        $this->enterSchool($admin, $school);

        Livewire::test(FeeIndex::class)
            ->set('fee_head_name', '')
            ->call('saveHead')
            ->assertHasErrors(['fee_head_name'])
            ->assertSee('The fee head name field is required.');
    }

    public function test_an_admin_can_assign_a_fee_and_the_pending_amount_is_the_assigned_amount(): void
    {
        [$school, $admin, $student, $head] = $this->enrolledStudentWithHead();
        $this->enterSchool($admin, $school);

        Livewire::test(FeeIndex::class)
            ->set('student_id', (string) $student->id)
            ->set('fee_head_id', (string) $head->id)
            ->set('amount', '15000.50')
            ->set('due_on', '2026-06-30')
            ->call('assign')
            ->assertHasNoErrors()
            ->assertSee('Fee assigned.');

        $assignment = FeeAssignment::query()->first();

        $this->assertNotNull($assignment);
        $this->assertSame(1500050, $assignment->amount_paise);

        $summary = app(StudentFeeSummary::class)->forStudent($student, $school->current_academic_year_id);

        $this->assertSame(1500050, $summary['assigned_paise']);
        $this->assertSame(0, $summary['paid_paise']);
        $this->assertSame(1500050, $summary['pending_paise']);
    }

    public function test_a_payment_reduces_the_pending_fee_and_cannot_exceed_it(): void
    {
        $this->freezeTime();
        [$school, $admin, $student, $head] = $this->enrolledStudentWithHead();
        app(SchoolContext::class)->set($school);

        app(AssignFee::class)->handle($school, [
            'student_id' => $student->id,
            'fee_head_id' => $head->id,
            'amount_paise' => 1500000,
            'due_on' => '2026-06-30',
        ]);

        $payment = app(RecordPayment::class)->handle($school, [
            'student_id' => $student->id,
            'amount_paise' => 500000,
            'paid_on' => now($school->timezone)->toDateString(),
            'method' => 'cash',
            'recorded_by_user_id' => $admin->id,
        ]);

        $this->assertSame(500000, $payment->amount_paise);
        $this->assertSame(1, PaymentAllocation::query()->count());
        $this->assertSame(500000, PaymentAllocation::query()->first()?->amount_paise);

        $summary = app(StudentFeeSummary::class)->forStudent($student->fresh(), $school->current_academic_year_id);

        $this->assertSame(500000, $summary['paid_paise']);
        $this->assertSame(1000000, $summary['pending_paise']);

        $this->expectException(SchoolRuleException::class);
        $this->expectExceptionMessage('This payment is more than the pending fee.');

        app(RecordPayment::class)->handle($school, [
            'student_id' => $student->id,
            'amount_paise' => 1000001,
            'paid_on' => now($school->timezone)->toDateString(),
            'method' => 'upi',
        ]);
    }

    public function test_the_same_fee_head_cannot_be_assigned_twice_in_one_year(): void
    {
        [$school, , $student, $head] = $this->enrolledStudentWithHead();
        app(SchoolContext::class)->set($school);

        app(AssignFee::class)->handle($school, [
            'student_id' => $student->id,
            'fee_head_id' => $head->id,
            'amount_paise' => 1500000,
        ]);

        $this->expectException(SchoolRuleException::class);
        $this->expectExceptionMessage('This fee is already assigned to the student for this academic year.');

        app(AssignFee::class)->handle($school, [
            'student_id' => $student->id,
            'fee_head_id' => $head->id,
            'amount_paise' => 1500000,
        ]);
    }

    public function test_a_fee_cannot_be_assigned_before_the_student_is_enrolled(): void
    {
        [$school, $admin] = $this->schoolAdmin();
        AcademicYear::factory()->current()->create(['school_id' => $school->id]);
        $school->refresh();
        $student = Student::factory()->create(['school_id' => $school->id]);
        $head = FeeHead::factory()->create(['school_id' => $school->id, 'name' => 'Tuition']);
        app(SchoolContext::class)->set($school);

        $this->expectException(SchoolRuleException::class);
        $this->expectExceptionMessage('Enroll the student before assigning a fee.');

        app(AssignFee::class)->handle($school, [
            'student_id' => $student->id,
            'fee_head_id' => $head->id,
            'amount_paise' => 1500000,
        ]);
    }

    public function test_pending_students_and_this_month_collection_are_summed_in_php(): void
    {
        $this->travelTo('2026-12-22 10:00:00');
        [$school, , $student, $head] = $this->enrolledStudentWithHead();
        app(SchoolContext::class)->set($school);
        $other = $this->enrollAnotherStudent($school);

        app(AssignFee::class)->handle($school, [
            'student_id' => $student->id,
            'fee_head_id' => $head->id,
            'amount_paise' => 1500000,
        ]);
        app(AssignFee::class)->handle($school, [
            'student_id' => $other->id,
            'fee_head_id' => $head->id,
            'amount_paise' => 1500000,
        ]);
        app(RecordPayment::class)->handle($school, [
            'student_id' => $student->id,
            'amount_paise' => 500000,
            'paid_on' => '2026-12-10',
            'method' => 'cash',
        ]);
        app(RecordPayment::class)->handle($school, [
            'student_id' => $other->id,
            'amount_paise' => 1500000,
            'paid_on' => '2026-11-02',
            'method' => 'bank',
        ]);

        $pending = app(StudentsWithPendingFees::class)->forYear($school->current_academic_year_id);

        $this->assertCount(1, $pending);
        $this->assertSame($student->id, $pending[0]['student_id']);
        $this->assertSame(1000000, $pending[0]['pending_paise']);
        $this->assertSame(1000000, app(StudentsWithPendingFees::class)->pendingTotal($school->current_academic_year_id));
        $this->assertSame(500000, app(FeeCollection::class)->thisMonth($school));
    }

    public function test_an_accountant_can_record_a_payment_and_a_teacher_cannot_open_fees(): void
    {
        [$school, , $student, $head] = $this->enrolledStudentWithHead();
        $accountant = User::factory()->memberOf($school, SchoolRole::Accountant)->create();
        $teacher = User::factory()->memberOf($school, SchoolRole::Teacher)->create();
        app(SchoolContext::class)->set($school);
        app(AssignFee::class)->handle($school, [
            'student_id' => $student->id,
            'fee_head_id' => $head->id,
            'amount_paise' => 1500000,
        ]);

        $this->enterSchool($accountant, $school);
        $this->get(route('fees.index'))->assertOk();

        Livewire::test(FeeIndex::class)
            ->set('payment_student_id', (string) $student->id)
            ->set('payment_amount', '1000.00')
            ->set('paid_on', now($school->timezone)->toDateString())
            ->set('method', 'cash')
            ->call('recordPayment')
            ->assertHasNoErrors()
            ->assertSee('Payment recorded.');

        $this->assertSame(100000, Payment::query()->first()?->amount_paise);

        $this->enterSchool($teacher, $school)
            ->get(route('fees.index'))
            ->assertForbidden();
    }

    public function test_a_student_fee_page_from_another_school_is_not_found(): void
    {
        [$school, $admin] = $this->schoolAdmin();
        $other = School::factory()->create();
        $foreign = Student::factory()->create(['school_id' => $other->id, 'first_name' => 'Hidden']);

        $this->enterSchool($admin, $school)
            ->get(route('fees.student', $foreign))
            ->assertNotFound();
    }

    public function test_a_fee_head_name_is_escaped_on_the_fees_page(): void
    {
        [$school, $admin] = $this->schoolAdmin();
        $this->enterSchool($admin, $school);

        Livewire::test(FeeIndex::class)
            ->set('fee_head_name', "<script>alert('xss')</script>")
            ->call('saveHead')
            ->assertSee('Fee head saved.');

        $this->get(route('fees.index'))
            ->assertOk()
            ->assertSee("<script>alert('xss')</script>")
            ->assertDontSee("<script>alert('xss')</script>", false);
    }

    public function test_a_future_payment_date_is_rejected(): void
    {
        $this->travelTo('2026-12-22 10:00:00');
        [$school, , $student, $head] = $this->enrolledStudentWithHead();
        app(SchoolContext::class)->set($school);
        app(AssignFee::class)->handle($school, [
            'student_id' => $student->id,
            'fee_head_id' => $head->id,
            'amount_paise' => 1500000,
        ]);

        $this->expectException(SchoolRuleException::class);
        $this->expectExceptionMessage('The paid on date cannot be in the future.');

        app(RecordPayment::class)->handle($school, [
            'student_id' => $student->id,
            'amount_paise' => 100000,
            'paid_on' => '2026-12-23',
            'method' => 'cash',
        ]);
    }

    public function test_the_student_fee_page_shows_paid_and_pending_amounts(): void
    {
        [$school, $admin, $student, $head] = $this->enrolledStudentWithHead();
        app(SchoolContext::class)->set($school);
        app(AssignFee::class)->handle($school, [
            'student_id' => $student->id,
            'fee_head_id' => $head->id,
            'amount_paise' => 1500000,
        ]);
        app(RecordPayment::class)->handle($school, [
            'student_id' => $student->id,
            'amount_paise' => 500000,
            'paid_on' => now($school->timezone)->toDateString(),
            'method' => 'cash',
        ]);

        $this->enterSchool($admin, $school)
            ->get(route('fees.student', $student))
            ->assertOk()
            ->assertSee('₹15,000.00')
            ->assertSee('₹5,000.00')
            ->assertSee('₹10,000.00');

        Livewire::test(StudentFees::class, ['student' => $student])
            ->assertSee($student->fullName());
    }

    /**
     * @return array{0: School, 1: User, 2: Student, 3: FeeHead}
     */
    private function enrolledStudentWithHead(): array
    {
        [$school, $admin] = $this->schoolAdmin();
        $year = AcademicYear::factory()->current()->create(['school_id' => $school->id]);
        $school->refresh();
        $student = $this->enrollStudent($school, $year, 'A');
        $head = FeeHead::factory()->create(['school_id' => $school->id, 'name' => 'Tuition']);

        return [$school, $admin, $student, $head];
    }

    private function enrollAnotherStudent(School $school): Student
    {
        $year = AcademicYear::query()->where('school_id', $school->id)->firstOrFail();

        return $this->enrollStudent($school, $year, 'B');
    }

    private function enrollStudent(School $school, AcademicYear $year, string $sectionName): Student
    {
        $class = SchoolClass::query()->where('school_id', $school->id)->where('name', '10')->first()
            ?? SchoolClass::factory()->create(['school_id' => $school->id, 'name' => '10']);
        $section = Section::factory()->create([
            'school_id' => $school->id,
            'school_class_id' => $class->id,
            'academic_year_id' => $year->id,
            'name' => $sectionName,
        ]);
        $student = Student::factory()->create(['school_id' => $school->id]);
        Enrollment::factory()->create([
            'school_id' => $school->id,
            'student_id' => $student->id,
            'section_id' => $section->id,
            'academic_year_id' => $year->id,
        ]);

        return $student;
    }

    /**
     * @return array{0: School, 1: User}
     */
    private function schoolAdmin(): array
    {
        $school = School::factory()->create(['timezone' => 'Asia/Kolkata']);
        $admin = User::factory()->memberOf($school, SchoolRole::Admin)->create();

        return [$school, $admin];
    }
}
