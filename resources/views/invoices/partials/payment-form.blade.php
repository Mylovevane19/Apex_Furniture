<form method="POST" action="{{ route('payments.store') }}" class="flex flex-col gap-4">
    @csrf
    <label class="flex flex-col gap-1.5">
        <span class="field-label">Invoice number</span>
        @if (isset($openInvoices))
            <select name="invoice_number" class="field font-mono" required>
                @forelse ($openInvoices as $open)
                    <option value="{{ $open->number }}" @selected($invoiceNumber === $open->number)>{{ $open->number }} — ${{ number_format($open->balance(), 2) }} due</option>
                @empty
                    <option value="">No open invoices</option>
                @endforelse
            </select>
        @else
            <input type="text" name="invoice_number" value="{{ $invoiceNumber }}" readonly class="field font-mono bg-surface-container-low">
        @endif
        @error('invoice_number')<span class="field-error">{{ $message }}</span>@enderror
    </label>
    <label class="flex flex-col gap-1.5">
        <span class="field-label">Amount received ($)</span>
        <input type="number" name="amount" step="0.01" min="0.01" required value="{{ old('amount', $defaultAmount ?? null) }}" class="field tabular-nums">
        @error('amount')<span class="field-error">{{ $message }}</span>@enderror
    </label>
    <label class="flex flex-col gap-1.5">
        <span class="field-label">Payment method</span>
        <select name="method" class="field">
            @foreach (\App\Enums\PaymentMethod::cases() as $method)
                <option value="{{ $method->value }}" @selected(old('method') === $method->value)>{{ $method->label() }}</option>
            @endforeach
        </select>
    </label>
    <div class="grid grid-cols-2 gap-3">
        <label class="flex flex-col gap-1.5">
            <span class="field-label">Date received</span>
            <input type="date" name="paid_on" required max="{{ now()->toDateString() }}" value="{{ old('paid_on', now()->toDateString()) }}" class="field tabular-nums">
        </label>
        <label class="flex flex-col gap-1.5">
            <span class="field-label">Bank reference</span>
            <input type="text" name="reference" maxlength="120" value="{{ old('reference') }}" placeholder="ACH-55120" class="field">
        </label>
    </div>
    <button type="submit" class="btn-primary w-full mt-1" @disabled(isset($openInvoices) && $openInvoices->isEmpty())>
        <i class="fa-solid fa-check" aria-hidden="true"></i> Record payment
    </button>
</form>
