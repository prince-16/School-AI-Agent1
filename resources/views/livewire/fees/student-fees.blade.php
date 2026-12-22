<div class="space-y-8">
    <div>
        <h1 class="text-2xl font-semibold text-slate-900">{{ $student->fullName() }}</h1>
        <p class="mt-1 text-sm text-slate-500">{{ $student->admission_number }} · {{ $currentYear?->name ?? 'No current academic year' }}</p>
    </div>

    @if ($statusMessage)
        <p class="rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ $statusMessage }}</p>
    @endif

    <div class="grid gap-4 sm:grid-cols-3">
        <section class="rounded-lg border border-slate-200 bg-white p-4">
            <p class="text-sm text-slate-500">Assigned</p>
            <p class="mt-2 text-lg font-semibold text-slate-900">{{ $assigned }}</p>
        </section>
        <section class="rounded-lg border border-slate-200 bg-white p-4">
            <p class="text-sm text-slate-500">Paid</p>
            <p class="mt-2 text-lg font-semibold text-slate-900">{{ $paid }}</p>
        </section>
        <section class="rounded-lg border border-slate-200 bg-white p-4">
            <p class="text-sm text-slate-500">Pending</p>
            <p class="mt-2 text-lg font-semibold text-slate-900">{{ $pending }}</p>
        </section>
    </div>

    <section class="space-y-3">
        <h2 class="text-sm font-semibold text-slate-900">Assigned fees</h2>
        <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white">
            <table class="min-w-full text-left text-sm">
                <thead class="border-b border-slate-200 text-slate-500">
                    <tr>
                        <th class="px-4 py-3 font-medium">Fee head</th>
                        <th class="px-4 py-3 font-medium">Assigned</th>
                        <th class="px-4 py-3 font-medium">Paid</th>
                        <th class="px-4 py-3 font-medium">Pending</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($fees['assignments'] as $assignment)
                        <tr class="border-b border-slate-100 last:border-0">
                            <td class="px-4 py-3 font-medium text-slate-900">{{ $assignment['fee_head'] }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ \App\Support\Money::format($assignment['amount_paise']) }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ \App\Support\Money::format($assignment['paid_paise']) }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ \App\Support\Money::format($assignment['pending_paise']) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-3 text-slate-500">No fees assigned for this academic year.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    @can('create', App\Models\Payment::class)
        <form wire:submit="recordPayment" class="space-y-4 rounded-lg border border-slate-200 bg-white p-4">
            <h2 class="text-sm font-semibold text-slate-900">Record a payment</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-form.field name="payment_amount" label="Amount in rupees" wire:model="payment_amount" />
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
        <h2 class="text-sm font-semibold text-slate-900">Payments</h2>
        <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white">
            <table class="min-w-full text-left text-sm">
                <thead class="border-b border-slate-200 text-slate-500">
                    <tr>
                        <th class="px-4 py-3 font-medium">Receipt</th>
                        <th class="px-4 py-3 font-medium">Amount</th>
                        <th class="px-4 py-3 font-medium">Paid on</th>
                        <th class="px-4 py-3 font-medium">Method</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($fees['payments'] as $payment)
                        <tr class="border-b border-slate-100 last:border-0">
                            <td class="px-4 py-3 font-medium text-slate-900">{{ $payment['receipt_number'] }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ \App\Support\Money::format($payment['amount_paise']) }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ $payment['paid_on'] }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ $payment['method'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-3 text-slate-500">No payments recorded yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <a href="{{ route('fees.index') }}" class="inline-block text-sm text-slate-700 underline-offset-4 hover:underline">Back to fees</a>
</div>
