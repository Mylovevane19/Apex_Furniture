<?php

namespace App\Http\Controllers;

use App\Enums\InvoiceType;
use App\Enums\PaymentMethod;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function index(Request $request): View
    {
        $request->validate(['status' => ['nullable', Rule::in(['paid', 'partial', 'overdue', 'open'])]]);

        $invoices = Invoice::with(['order.client'])->withSum('payments', 'amount')->orderByDesc('issued_on')->orderByDesc('id')->get();
        $filtered = $request->filled('status')
            ? $invoices->filter(fn (Invoice $i) => $i->status() === $request->query('status'))
            : $invoices;

        $monthStart = now()->startOfMonth();
        $monthPayments = Payment::with('invoice.order')->whereDate('paid_on', '>=', $monthStart)->get();
        $outstanding = $invoices->filter(fn (Invoice $i) => $i->balance() > 0);

        // Deposits held: payments against deposit invoices of orders still in the workshop.
        $deposits = Payment::whereHas('invoice', fn ($q) => $q->where('type', InvoiceType::Deposit->value)
            ->whereHas('order', fn ($o) => $o->active()))->get();

        $page = \Illuminate\Pagination\Paginator::resolveCurrentPage();
        $paged = new \Illuminate\Pagination\LengthAwarePaginator(
            $filtered->values()->forPage($page, 12), $filtered->count(), 12, $page,
            ['path' => $request->url(), 'query' => $request->query()],
        );

        return view('invoices.index', [
            'invoices' => $paged,
            'collected' => $monthPayments->sum('amount'),
            'collectedCount' => $monthPayments->pluck('invoice_id')->unique()->count(),
            'collectedClients' => $monthPayments->map(fn ($p) => $p->invoice->order->client_id)->unique()->count(),
            'depositsHeld' => $deposits->sum('amount'),
            'depositOrders' => $deposits->load('invoice')->pluck('invoice.order_id')->unique()->count(),
            'outstandingAmount' => $outstanding->sum(fn (Invoice $i) => $i->balance()),
            'outstandingCount' => $outstanding->count(),
            'openInvoices' => $outstanding->values(),
            'methods' => PaymentMethod::cases(),
            'activeStatus' => $request->query('status'),
            'selectedInvoice' => $request->query('invoice'),
        ]);
    }

    public function create(Request $request): View
    {
        $orders = Order::with('client')->withSum('invoices', 'amount')->orderByDesc('created_at')->get()
            ->filter(fn (Order $o) => $o->contract_value - (float) $o->invoices_sum_amount > 0.009)
            ->values();

        $selected = $request->filled('order') ? $orders->firstWhere('reference', $request->query('order')) : null;

        return view('invoices.create', [
            'orders' => $orders,
            'selected' => $selected,
            'types' => InvoiceType::cases(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'order_id' => ['required', 'exists:orders,id'],
            'type' => ['required', Rule::enum(InvoiceType::class)],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'description' => ['nullable', 'string', 'max:255'],
            'issued_on' => ['required', 'date'],
            'due_on' => ['required', 'date', 'after_or_equal:issued_on'],
        ]);

        $order = Order::findOrFail($data['order_id']);
        $remaining = $order->uninvoiced();

        if ($data['amount'] - $remaining > 0.009) {
            return back()->withInput()->withErrors([
                'amount' => 'Only $'.number_format($remaining, 2)." of {$order->reference}'s contract value is left to invoice.",
            ]);
        }

        $invoice = Invoice::create([...$data, 'issued_by' => $request->user()->id]);

        return redirect()->route('invoices.show', $invoice)->with('status', "{$invoice->number} issued to {$order->client->organization}.");
    }

    public function show(Request $request, Invoice $invoice): View
    {
        Gate::authorize('view-invoice', $invoice);
        $invoice->load(['order.client', 'payments.recorder', 'issuer']);

        return view('invoices.show', [
            'invoice' => $invoice,
            'methods' => PaymentMethod::cases(),
            'canRecord' => $request->user()->hasRole(\App\Enums\Role::Admin, \App\Enums\Role::Accountant),
        ]);
    }
}
