<?php

namespace Tests\Feature;

use App\Actions\Fees\AssignFee;
use App\Actions\Fees\RecordPayment;
use App\Enums\SchoolRole;
use App\Livewire\Assistant\AssistantChat;
use App\Models\AcademicYear;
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
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\Concerns\InteractsWithSchools;
use Tests\TestCase;

class AssistantGeminiTest extends TestCase
{
    use InteractsWithSchools, RefreshDatabase;

    public function test_a_gemini_fee_answer_returns_the_thought_signature_on_the_next_request(): void
    {
        [$school, $admin] = $this->studentWithFee();
        config([
            'services.openai.key' => 'gemini-test-key',
            'services.openai.model' => 'gemini-3.8-flash',
            'services.openai.base_url' => 'https://generativelanguage.googleapis.com/v1beta/openai',
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'https://generativelanguage.googleapis.com/v1beta/openai/chat/completions' => Http::sequence()
                ->push([
                    'choices' => [[
                        'message' => [
                            'role' => 'assistant',
                            'content' => null,
                            'tool_calls' => [[
                                'id' => 'function-call-1',
                                'type' => 'function',
                                'function' => [
                                    'name' => 'studentFeeSummary',
                                    'arguments' => '{"student":"Tarun"}',
                                ],
                                'extra_content' => [
                                    'google' => [
                                        'thought_signature' => 'sig-tarun-fee',
                                    ],
                                ],
                            ]],
                        ],
                    ]],
                ])
                ->push([
                    'choices' => [[
                        'message' => [
                            'role' => 'assistant',
                            'content' => [
                                ['type' => 'text', 'text' => 'Tarun Sharma has paid ₹5,000.00 and ₹10,000.00 is pending.'],
                            ],
                        ],
                    ]],
                ]),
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

        Http::assertSentCount(2);
        Http::assertSent(function (Request $request): bool {
            $signature = data_get($request->data(), 'messages.2.tool_calls.0.extra_content.google.thought_signature');

            return $request->url() === 'https://generativelanguage.googleapis.com/v1beta/openai/chat/completions'
                && $request->hasHeader('Authorization', 'Bearer gemini-test-key')
                && $signature === 'sig-tarun-fee';
        });
    }

    /**
     * @return array{0: School, 1: User}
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
        Enrollment::factory()->create([
            'school_id' => $school->id,
            'student_id' => $tarun->id,
            'section_id' => $section->id,
            'academic_year_id' => $year->id,
        ]);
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

        return [$school, $admin];
    }
}
