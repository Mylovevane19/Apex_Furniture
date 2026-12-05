<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Models\Invoice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PaymentController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'invoice_number' => ['required', 'string', 'exists:invoices,number'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'method' => ['required', Rule::enum(PaymentMethod::class)],
            'reference' => ['nullable', 'string', 'max:120'],
            'paid_on' => ['required', 'date', 'before_or_equal:today'],
        ], [
            'invoice_number.exists' => 'No invoice with that number exists.',
        ]);

        $payment = DB::transaction(function () use ($data, $request) {
            // Lock the invoice row so two clerks cannot over-collect concurrently.
            $invoice = Invoice::where('number', $data['invoice_number'])->lockForUpdate()->firstOrFail();
            $balance = $invoice->balance();

            if ($data['amount'] - $balance > 0.009) {
                return 'Payment exceeds the outstanding balance of $'.number_format($balance, 2).'.';
            }

            return $invoice->payments()->create([
                'amount' => $data['amount'],
                'method' => $data['method'],
                'reference' => $data['reference'] ?? null,
                'paid_on' => $data['paid_on'],
                'recorded_by' => $request->user()->id,
            ]);
        });

        if (is_string($payment)) {
            return back()->withInput()->withErrors(['amount' => $payment]);
        }

        return back()->with('status', "Payment {$payment->receipt_number} of $".number_format($payment->amount, 2)." recorded against {$data['invoice_number']}.");
    }
}
