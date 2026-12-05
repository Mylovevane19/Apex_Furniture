<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Order;
use App\Models\Payment;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Printable PDF documents: design spec sheets, invoices and payment receipts.
 */
class DocumentController extends Controller
{
    public function specSheet(Order $order): Response
    {
        Gate::authorize('view-order', $order);
        $order->load(['client', 'productLine', 'designer', 'revisions', 'materials.material', 'schedule.bay']);

        $revision = $order->revisions->first();
        $blueprint = null;
        if ($revision?->isPreviewable() && Storage::disk('local')->exists($revision->file_path)) {
            $blueprint = 'data:'.$revision->file_mime.';base64,'.base64_encode(Storage::disk('local')->get($revision->file_path));
        }

        return Pdf::loadView('documents.spec-sheet', compact('order', 'revision', 'blueprint'))
            ->setPaper('a4')
            ->download("{$order->reference}-design-spec".($revision ? "-rev{$revision->revision}" : '').'.pdf');
    }

    public function invoice(Invoice $invoice): Response
    {
        Gate::authorize('view-invoice', $invoice);
        $invoice->load(['order.client', 'payments']);

        return Pdf::loadView('documents.invoice', compact('invoice'))
            ->setPaper('a4')
            ->download("{$invoice->number}.pdf");
    }

    public function receipt(Payment $payment): Response
    {
        Gate::authorize('view-payment', $payment);
        $payment->load(['invoice.order.client', 'recorder']);

        return Pdf::loadView('documents.receipt', compact('payment'))
            ->setPaper('a5')
            ->download("{$payment->receipt_number}.pdf");
    }
}
