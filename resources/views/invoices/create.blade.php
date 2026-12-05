<x-app-layout title="Generate invoice" subtitle="Milestone billing against a commercial order's contract value">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <section class="lg:col-span-7 card p-6">
            <form method="POST" action="{{ route('invoices.store') }}" class="grid grid-cols-1 md:grid-cols-2 gap-5" data-invoice-form>
                @csrf
                <label class="flex flex-col gap-1.5 md:col-span-2">
                    <span class="field-label">Order</span>
                    <select name="order_id" required class="field" data-invoice-order>
                        <option value="">Select an order…</option>
                        @foreach ($orders as $order)
                            @php $remaining = $order->contract_value - (float) $order->invoices_sum_amount; @endphp
                            <option value="{{ $order->id }}" data-contract="{{ $order->contract_value }}" data-remaining="{{ round($remaining, 2) }}"
                                    @selected((int) old('order_id', $selected?->id) === $order->id)>
                                {{ $order->reference }} — {{ $order->client->organization }} ({{ $order->title }}) · ${{ number_format($remaining, 2) }} uninvoiced
                            </option>
                        @endforeach
                    </select>
                </label>
                <label class="flex flex-col gap-1.5">
                    <span class="field-label">Invoice type</span>
                    <select name="type" class="field" data-invoice-type>
                        @foreach ($types as $type)
                            <option value="{{ $type->value }}" @selected(old('type') === $type->value)>{{ $type->label() }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="flex flex-col gap-1.5">
                    <span class="field-label">Amount ($)</span>
                    <input type="number" name="amount" step="0.01" min="0.01" required value="{{ old('amount') }}" class="field tabular-nums" data-invoice-amount>
                    <span class="font-body text-body-sm text-on-surface-variant" data-invoice-hint>Deposit defaults to 50% of the contract; final balance to whatever is left.</span>
                </label>
                <label class="flex flex-col gap-1.5">
                    <span class="field-label">Issued on</span>
                    <input type="date" name="issued_on" required value="{{ old('issued_on', now()->toDateString()) }}" class="field">
                </label>
                <label class="flex flex-col gap-1.5">
                    <span class="field-label">Due on</span>
                    <input type="date" name="due_on" required value="{{ old('due_on', now()->addDays(14)->toDateString()) }}" class="field">
                </label>
                <label class="flex flex-col gap-1.5 md:col-span-2">
                    <span class="field-label">Description (optional)</span>
                    <input type="text" name="description" maxlength="255" value="{{ old('description') }}" placeholder="50% production deposit — joinery & timber" class="field">
                </label>
                <div class="md:col-span-2 flex justify-end gap-3 pt-4 border-t border-outline-variant">
                    <a href="{{ route('invoices.index') }}" class="btn-secondary">Cancel</a>
                    <button type="submit" class="btn-primary"><i class="fa-solid fa-file-invoice-dollar" aria-hidden="true"></i> Issue invoice</button>
                </div>
            </form>
        </section>
        <aside class="lg:col-span-5 card p-6 flex flex-col gap-3">
            <h2 class="font-headline text-title-lg text-on-surface">Billing rules</h2>
            <ul class="flex flex-col gap-2 font-body text-body-md text-on-surface-variant list-disc pl-5">
                <li>The sum of an order's invoices can never exceed its contract value.</li>
                <li>Payments can never exceed an invoice's outstanding balance.</li>
                <li>Every payment issues a numbered receipt the client can download from the portal.</li>
            </ul>
        </aside>
    </div>
</x-app-layout>
