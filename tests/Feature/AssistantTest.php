<?php

namespace Tests\Feature;

use App\Actions\Fees\AssignFee;
use App\Actions\Fees\RecordPayment;
use App\Assistant\LlmResponse;
use App\Contracts\LlmClient;
use App\Enums\SchoolRole;
use App\Livewire\Assistant\AssistantChat;
use App\Models\AcademicYear;
use App\Models\AiConversation;
use App\Models\AiMessage;
use App\Models\Enrollment;
use App\Models\FeeHead;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use App\Services\SchoolContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\Concerns\InteractsWithSchools;
use Tests\TestCase;

class AssistantTest extends TestCase
{
    use InteractsWithSchools, RefreshDatabase;

    public function test_the_assistant_answers_a_fee_question_from_the_tool_result(): void
    {
        [$school, $admin, $student] = $this->studentWithFee();
        $this->fakeAssistant([
            new LlmResponse(null, [[
                'id' => 'call_1',
                'name' => 'studentFeeSummary',
                'arguments' => ['student' => 'Tarun'],
            ]]),
            new LlmResponse('Tarun Sharma has paid ₹5,000.00 and ₹10,000.00 is pending.'),
        ]);
        $this->enterSchool($admin, $school);

        Livewire::test(AssistantChat::class)
            ->set('question', 'Tarun ne kitni fee di hai?')
            ->call('send')
            ->assertHasNoErrors()
            ->assertSee('Tarun Sharma has paid ₹5,000.00 and ₹10,000.00 is pending.');

        $tool = AiMessage::query()->where('role', 'tool')->first();

        $this->assertNotNull($tool);
        $this->assertSame('studentFeeSummary', $tool->tool_name);
        $this->assertStringContainsString('"paid_paise":500000', $tool->content);
        $this->assertStringContainsString('"pending_paise":1000000', $tool->content);
        $this->assertSame($student->id, Student::query()->where('first_name', 'Tarun')->value('id'));
    }

    public function test_an_unknown_student_is_reported_without_inventing_a_fee(): void
    {
        [$school, $admin] = $this->studentWithFee();
        $this->fakeAssistant([
            new LlmResponse(null, [[
                'id' => 'call_1',
                'name' => 'studentFeeSummary',
                'arguments' => ['student' => 'Nobody'],
            ]]),
            new LlmResponse('No student matched that name in this school.'),
        ]);
        $this->enterSchool($admin, $school);

        Livewire::test(AssistantChat::class)
            ->set('question', 'What is the pending fee of Nobody?')
            ->call('send')
            ->assertSee('No student matched that name in this school.');

        $tool = AiMessage::query()->where('role', 'tool')->first();

        $this->assertNotNull($tool);
        $this->assertStringContainsString('"found":false', $tool->content);
        $this->assertStringNotContainsString('pending_paise', $tool->content);
    }

    public function test_a_teacher_cannot_use_a_fee_tool(): void
    {
        [$school] = $this->studentWithFee();
        $teacher = User::factory()->memberOf($school, SchoolRole::Teacher)->create();
        $fake = $this->fakeAssistant([
            new LlmResponse(null, [[
                'id' => 'call_1',
                'name' => 'studentFeeSummary',
                'arguments' => ['student' => 'Tarun'],
            ]]),
            new LlmResponse('You cannot use that school record.'),
        ]);
        $this->enterSchool($teacher, $school);

        $this->get(route('assistant.index'))->assertOk();

        Livewire::test(AssistantChat::class)
            ->set('question', 'What is the pending fee of Tarun?')
            ->call('send')
            ->assertSee('You cannot use that school record.');

        $toolNames = array_column(array_column($fake->toolSets[0], 'function'), 'name');

        $this->assertSame(['enrollmentCount'], $toolNames);
        $this->assertStringContainsString('You cannot use that school record.', AiMessage::query()->where('role', 'tool')->value('content'));
    }

    public function test_a_reply_without_a_tool_cannot_invent_a_fee_amount(): void
    {
        [$school, $admin] = $this->studentWithFee();
        $this->fakeAssistant([
            new LlmResponse('Tarun still owes ₹99,999.00.'),
        ]);
        $this->enterSchool($admin, $school);

        Livewire::test(AssistantChat::class)
            ->set('question', 'What is the pending fee of Tarun?')
            ->call('send')
            ->assertSee('I can only answer school figures from the school records. Please ask the question again.')
            ->assertDontSee('₹99,999.00');
    }

    public function test_enrollment_count_comes_from_current_enrollments(): void
    {
        [$school, $admin] = $this->studentWithFee();
        $this->fakeAssistant([
            new LlmResponse(null, [[
                'id' => 'call_1',
                'name' => 'enrollmentCount',
                'arguments' => [],
            ]]),
            new LlmResponse('2 students are enrolled.'),
        ]);
        $this->enterSchool($admin, $school);

        Livewire::test(AssistantChat::class)
            ->set('question', 'How many students are enrolled?')
            ->call('send')
            ->assertSee('2 students are enrolled.');

        $this->assertStringContainsString('"enrolled":2', AiMessage::query()->where('role', 'tool')->value('content'));
    }

    public function test_this_month_collection_uses_the_school_month(): void
    {
        $this->travelTo('2026-12-22 10:00:00');
        [$school, $admin] = $this->studentWithFee();
        $this->fakeAssistant([
            new LlmResponse(null, [[
                'id' => 'call_1',
                'name' => 'feeCollection',
                'arguments' => ['period' => 'this month'],
            ]]),
            new LlmResponse('This month the school collected ₹5,000.00.'),
        ]);
        $this->enterSchool($admin, $school);

        Livewire::test(AssistantChat::class)
            ->set('question', 'What is the total fee collection this month?')
            ->call('send')
            ->assertSee('This month the school collected ₹5,000.00.');

        $tool = AiMessage::query()->where('role', 'tool')->value('content');

        $this->assertStringContainsString('"collected_paise":500000', $tool);
        $this->assertStringContainsString('"starts_on":"2026-12-01"', $tool);
        $this->assertStringContainsString('"ends_on":"2026-12-31"', $tool);
    }

    public function test_a_missing_api_key_does_not_invent_an_answer(): void
    {
        [$school, $admin] = $this->studentWithFee();
        config(['services.openai.key' => null]);
        Http::preventStrayRequests();
        $this->enterSchool($admin, $school);

        Livewire::test(AssistantChat::class)
            ->set('question', 'How many students are enrolled?')
            ->call('send')
            ->assertSee('The assistant is not configured. Add OPENAI_API_KEY to use it.');

        $this->assertSame(0, AiMessage::query()->where('role', 'assistant')->count());
    }

    public function test_another_users_chat_cannot_be_opened(): void
    {
        [$school, $admin] = $this->studentWithFee();
        $other = User::factory()->memberOf($school, SchoolRole::Accountant)->create();
        app(SchoolContext::class)->set($school);
        $conversation = new AiConversation;
        $conversation->school_id = $school->id;
        $conversation->user_id = $other->id;
        $conversation->title = 'Private fee question';
        $conversation->save();

        $this->enterSchool($admin, $school);

        Livewire::test(AssistantChat::class)
            ->call('open', $conversation->id)
            ->assertForbidden();
    }

    public function test_an_empty_question_is_rejected(): void
    {
        [$school, $admin] = $this->studentWithFee();
        $this->enterSchool($admin, $school);

        Livewire::test(AssistantChat::class)
            ->set('question', '')
            ->call('send')
            ->assertHasErrors(['question'])
            ->assertSee('The question field is required.');
    }

    /**
     * @param  list<LlmResponse>  $responses
     */
    private function fakeAssistant(array $responses): object
    {
        $fake = new class($responses) implements LlmClient
        {
            /** @var list<list<array<string, mixed>>> */
            public array $toolSets = [];

            /**
             * @param  list<LlmResponse>  $responses
             */
            public function __construct(private array $responses) {}

            public function complete(array $messages, array $tools = []): LlmResponse
            {
                $this->toolSets[] = $tools;

                return array_shift($this->responses) ?? new LlmResponse('No fake answer left.');
            }
        };

        $this->app->instance(LlmClient::class, $fake);

        return $fake;
    }

    /**
     * @return array{0: School, 1: User, 2: Student}
     */
    private function studentWithFee(): array
    {
        $school = School::factory()->create(['timezone' => 'Asia/Kolkata']);
        $admin = User::factory()->memberOf($school, SchoolRole::Admin)->create();
        $year = AcademicYear::factory()->current()->create(['school_id' => $school->id]);
        $school->refresh();
        $class = SchoolClass::factory()->create(['school_id' => $school->id, 'name' => '10']);
        $section = Section::factory()->create([
            'school_id' => $school->id,
            'school_class_id' => $class->id,
            'academic_year_id' => $year->id,
            'name' => 'A',
        ]);
        $tarun = Student::factory()->create([
            'school_id' => $school->id,
            'first_name' => 'Tarun',
            'last_name' => 'Sharma',
            'admission_number' => 'GWH-101',
        ]);
        $abhishek = Student::factory()->create([
            'school_id' => $school->id,
            'first_name' => 'Abhishek',
            'last_name' => 'Gupta',
            'admission_number' => 'GWH-102',
        ]);

        foreach ([$tarun, $abhishek] as $student) {
            Enrollment::factory()->create([
                'school_id' => $school->id,
                'student_id' => $student->id,
                'section_id' => $section->id,
                'academic_year_id' => $year->id,
            ]);
        }

        $head = FeeHead::factory()->create(['school_id' => $school->id, 'name' => 'Tuition']);
        app(SchoolContext::class)->set($school);
        app(AssignFee::class)->handle($school, [
            'student_id' => $tarun->id,
            'fee_head_id' => $head->id,
            'amount_paise' => 1500000,
        ]);
        app(RecordPayment::class)->handle($school, [
            'student_id' => $tarun->id,
            'amount_paise' => 500000,
            'paid_on' => '2026-12-10',
            'method' => 'cash',
        ]);

        return [$school, $admin, $tarun];
    }
}
