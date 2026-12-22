<div class="space-y-8">
    <div>
        <h1 class="text-2xl font-semibold text-slate-900">Fees</h1>
        <p class="mt-1 text-sm text-slate-500">Amounts are stored in paise. Pending fee is assigned minus paid, calculated in the app.</p>
    </div>

    @if ($statusMessage)
        <p class="rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ $statusMessage }}</p>
    @endif

    <div class="grid gap-4 sm:grid-cols-3">
        <section class="rounded-lg border border-slate-200 bg-white p-4">
            <p class="text-sm text-slate-500">Current academic year</p>
            <p class="mt-2 text-lg font-semibold text-slate-900">{{ $currentYear?->name ?? 'Not set' }}</p>
        </section>
        <section class="rounded-lg border border-slate-200 bg-white p-4">
            <p class="text-sm text-slate-500">Pending fees</p>
            <p class="mt-2 text-lg font-semibold text-slate-900">{{ $pendingTotal }}</p>
        </section>
        <section class="rounded-lg border border-slate-200 bg-white p-4">
            <p class="text-sm text-slate-500">Collected this month</p>
            <p class="mt-2 text-lg font-semibold text-slate-900">{{ $collectedThisMonth }}</p>
        </section>
    </div>

    @can('create', App\Models\FeeHead::class)
        <form wire:submit="saveHead" class="space-y-4 rounded-lg border border-slate-200 bg-white p-4">
            <h2 class="text-sm font-semibold text-slate-900">Add a fee head</h2>
            <x-form.field name="fee_head_name" label="Fee head name" wire:model="fee_head_name" placeholder="Tuition" />
            <x-form.button>Save fee head</x-form.button>
        </form>

        <form wire:submit="assign" class="space-y-4 rounded-lg border border-slate-200 bg-white p-4">
            <h2 class="text-sm font-semibold text-slate-900">Assign a fee</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="student_id" class="block text-sm font-medium text-slate-700">Student</label>
                    <select id="student_id" wire:model="student_id" class="mt-1 w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Choose a student</option>
                        @foreach ($students as $student)
                            <option value="{{ $student->id }}">{{ $student->fullName() }} · {{ $student->admission_number }}</option>
                        @endforeach
                    </select>
                    @error('student_id')
                        <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="fee_head_id" class="block text-sm font-medium text-slate-700">Fee head</label>
                    <select id="fee_head_id" wire:model="fee_head_id" class="mt-1 w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Choose a fee head</option>
                        @foreach ($heads as $head)
                            <option value="{{ $head->id }}">{{ $head->name }}</option>
                        @endforeach
                    </select>
                    @error('fee_head_id')
                        <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
                    @enderror
                </div>
                <x-form.field name="amount" label="Amount in rupees" wire:model="amount" placeholder="15000.00" />
                <x-form.field name="due_on" label="Due date" type="date" wire:model="due_on" />
            </div>
            <x-form.button>Assign fee</x-form.button>
        </form>

        <form wire:submit="recordPayment" class="space-y-4 rounded-lg border border-slate-200 bg-white p-4">
            <h2 class="text-sm font-semibold text-slate-900">Record a payment</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="payment_student_id" class="block text-sm font-medium text-slate-700">Student</label>
                    <select id="payment_student_id" wire:model="payment_student_id" class="mt-1 w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Choose a student</option>
                        @foreach ($students as $student)
                            <option value="{{ $student->id }}">{{ $student->fullName() }} · {{ $student->admission_number }}</option>
                        @endforeach
                    </select>
                    @error('payment_student_id')
                        <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
                    @enderror
                </div>
                <x-form.field name="payment_amount" label="Amount in rupees" wire:model="payment_amount" placeholder="5000.00" />
                <x-form.field name="paid_on" label="Paid on" type="date" wire:model="paid_on" />
                <div>
                    <label for="method" class="block text-sm font-medium text-slate-700">Method</label>
                    <select id="method" wire:model="method" class="mt-1 w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm">
                        @foreach ($methods as $method)
                            <option value="{{ $method->value }}">{{ $method->label() }}</option>
                        @endforeach
                    </select>
                    @error('method')
                        <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
                    @enderror
                </div>
                <x-form.field name="reference" label="Reference" wire:model="reference" />
            </div>
            <x-form.button>Record payment</x-form.button>
        </form>
    @endcan

    <section class="space-y-3">
        <h2 class="text-sm font-semibold text-slate-900">Students with pending fees</h2>
        <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white">
            <table class="min-w-full text-left text-sm">
                <thead class="border-b border-slate-200 text-slate-500">
                    <tr>
                        <th class="px-4 py-3 font-medium">Student</th>
                        <th class="px-4 py-3 font-medium">Admission number</th>
                        <th class="px-4 py-3 font-medium">Pending</th>
                        <th class="px-4 py-3 font-medium"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($pendingStudents as $row)
                        <tr class="border-b border-slate-100 last:border-0">
                            <td class="px-4 py-3 font-medium text-slate-900">{{ $row['name'] }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ $row['admission_number'] }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ \App\Support\Money::format($row['pending_paise']) }}</td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('fees.student', $row['student_id']) }}" class="text-slate-700 underline-offset-4 hover:underline">View</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-3 text-slate-500">No pending fees.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="space-y-3">
        <h2 class="text-sm font-semibold text-slate-900">Assigned fees</h2>
        <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white">
            <table class="min-w-full text-left text-sm">
                <thead class="border-b border-slate-200 text-slate-500">
                    <tr>
                        <th class="px-4 py-3 font-medium">Student</th>
                        <th class="px-4 py-3 font-medium">Fee head</th>
                        <th class="px-4 py-3 font-medium">Assigned</th>
                        <th class="px-4 py-3 font-medium">Pending</th>
                        <th class="px-4 py-3 font-medium">Due</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($assignments as $assignment)
                        <tr class="border-b border-slate-100 last:border-0">
                            <td class="px-4 py-3 font-medium text-slate-900">{{ $assignment['student'] }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ $assignment['fee_head'] }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ $assignment['amount'] }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ $assignment['pending'] }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ $assignment['due_on'] ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-3 text-slate-500">No fees assigned for this academic year.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="space-y-3">
        <h2 class="text-sm font-semibold text-slate-900">Recent payments</h2>
        <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white">
            <table class="min-w-full text-left text-sm">
                <thead class="border-b border-slate-200 text-slate-500">
                    <tr>
                        <th class="px-4 py-3 font-medium">Receipt</th>
                        <th class="px-4 py-3 font-medium">Student</th>
                        <th class="px-4 py-3 font-medium">Amount</th>
                        <th class="px-4 py-3 font-medium">Paid on</th>
                        <th class="px-4 py-3 font-medium">Method</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($payments as $payment)
                        <tr class="border-b border-slate-100 last:border-0">
                            <td class="px-4 py-3 font-medium text-slate-900">{{ $payment->receipt_number }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ $payment->student->fullName() }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ \App\Support\Money::format($payment->amount_paise) }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ $payment->paid_on->toDateString() }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ $payment->method->label() }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-3 text-slate-500">No payments recorded yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
