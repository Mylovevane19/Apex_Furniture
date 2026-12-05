<!DOCTYPE html>
<html><head><meta charset="utf-8">@include('documents._styles')</head>
<body>
@include('documents._header', ['docTitle' => 'Payment receipt', 'docNumber' => $payment->receipt_number])

<h1>${{ number_format($payment->amount, 2) }} received</h1>
<div class="muted">Thank you — this receipt confirms payment against invoice {{ $payment->invoice->number }}.</div>

<h2>Details</h2>
<table class="kv" style="width:100%;">
    <tr><td class="k">Received from</td><td>{{ $payment->invoice->order->client->organization }}</td></tr>
    <tr><td class="k">Date received</td><td>{{ $payment->paid_on->format('M j, Y') }}</td></tr>
    <tr><td class="k">Method</td><td>{{ $payment->method->label() }}</td></tr>
    <tr><td class="k">Bank reference</td><td class="mono">{{ $payment->reference ?? '—' }}</td></tr>
    <tr><td class="k">Invoice</td><td class="mono">{{ $payment->invoice->number }} ({{ $payment->invoice->type->label() }})</td></tr>
    <tr><td class="k">Order</td><td><span class="mono">{{ $payment->invoice->order->reference }}</span> — {{ $payment->invoice->order->title }}</td></tr>
    <tr><td class="k">Invoice balance after payment</td><td class="mono">${{ number_format($payment->invoice->balance(), 2) }}</td></tr>
    <tr><td class="k">Recorded by</td><td>{{ $payment->recorder?->name ?? 'Finance' }}</td></tr>
</table>
</body></html>
