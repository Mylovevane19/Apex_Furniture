<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PortalController extends Controller
{
    public function index(Request $request): View
    {
        $client = $request->user()->client;
        abort_unless($client, 403, 'Your login is not linked to a client organisation.');

        $orders = $client->orders()
            ->with(['latestRevision', 'invoices.payments', 'productLine'])
            ->orderByRaw("case when stage = 'delivered' then 1 else 0 end")
            ->orderBy('requested_delivery_date')
            ->get();

        $invoices = Invoice::whereIn('order_id', $orders->pluck('id'))
            ->with(['order', 'payments'])
            ->withSum('payments', 'amount')
            ->orderByDesc('issued_on')
            ->get();

        $payments = Payment::whereIn('invoice_id', $invoices->pluck('id'))
            ->with('invoice.order')
            ->orderByDesc('paid_on')
            ->get();

        $contractTotal = $orders->sum('contract_value');
        $paidTotal = $payments->sum('amount');

        return view('portal.index', compact('client', 'orders', 'invoices', 'payments', 'contractTotal', 'paidTotal'));
    }

    public function order(Request $request, Order $order): View
    {
        Gate::authorize('view-order', $order);

        $order->load(['revisions', 'invoices.payments', 'productLine', 'stageUpdates', 'schedule']);

        return view('portal.order', [
            'client' => $request->user()->client,
            'order' => $order,
        ]);
    }
}
