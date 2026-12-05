<!DOCTYPE html>
<html><head><meta charset="utf-8">@include('documents._styles')</head>
<body>
@include('documents._header', ['docTitle' => 'Tax invoice', 'docNumber' => $invoice->number])

<table style="width:100%;">
    <tr>
        <td style="width:55%; vertical-align:top;">
            <div class="muted" style="font-size:9px; text-transform:uppercase;">Bill to</div>
            <strong>{{ $invoice->order->client->organization }}</strong><br>
            Attn: {{ $invoice->order->client->contact_name }}<br>
            {{ $invoice->order->client->email }}<br>
            {{ $invoice->order->client->address }}
        </td>
        <td style="vertical-align:top;">
            <table class="kv" style="width:100%;">
                <tr><td class="k">Issued</td><td>{{ $invoice->issued_on->format('M j, Y') }}</td></tr>
                <tr><td class="k">Due</td><td>{{ $invoice->due_on->format('M j, Y') }}</td></tr>
                <tr><td class="k">Order</td><td class="mono">{{ $invoice->order->reference }}</td></tr>
                <tr><td class="k">Status</td><td>{{ $invoice->statusLabel() }}</td></tr>
            </table>
        </td>
    </tr>
</table>

<h2>Charges</h2>
<table class="grid">
    <tr><th>Description</th><th class="right" style="width:120px;">Amount</th></tr>
    <tr>
        <td>
            <strong>{{ $invoice->type->label() }}</strong> — {{ $invoice->order->title }}<br>
            <span class="muted">{{ $invoice->description ?: 'Contract value $'.number_format($invoice->order->contract_value, 2) }}</span>
        </td>
        <td class="right mono">${{ number_format($invoice->amount, 2) }}</td>
    </tr>
    @foreach ($invoice->payments as $payment)
        <tr><td class="muted">Payment received {{ $payment->paid_on->format('M j, Y') }} · {{ $payment->method->label() }} · {{ $payment->receipt_number }}</td><td class="right mono">−${{ number_format($payment->amount, 2) }}</td></tr>
    @endforeach
    <tr><td class="right total">Balance due</td><td class="right mono total">${{ number_format($invoice->balance(), 2) }}</td></tr>
</table>

<h2>Remittance</h2>
<div class="box">
    Please reference <span class="mono">{{ $invoice->number }}</span> on all ACH, wire or check payments.<br>
    Apex Custom Furniture &amp; Commercial Interiors Ltd · Accounts receivable · ops@apexatelier.com
</div>
</body></html>
