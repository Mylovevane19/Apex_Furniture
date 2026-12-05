<!DOCTYPE html>
<html><head><meta charset="utf-8">@include('documents._styles')</head>
<body>
@include('documents._header', ['docTitle' => 'Design specification', 'docNumber' => $order->reference.($revision ? ' · Rev '.$revision->revision : '')])

<h1>{{ $order->title }}</h1>
<div class="muted">{{ $order->client->organization }} · {{ $order->productLine->name }} · {{ $order->quantity }} unit{{ $order->quantity > 1 ? 's' : '' }}</div>

@if ($blueprint)
    <div style="margin-top:12px;"><img src="{{ $blueprint }}" style="width:100%;"></div>
@endif

<h2>Specification</h2>
<table class="kv" style="width:100%;">
    <tr><td class="k">Dimensions (L × W × H)</td><td class="mono">{{ $revision?->dimensions ?? 'To be confirmed' }}</td></tr>
    <tr><td class="k">Joinery &amp; finish</td><td>{{ $revision?->joinery_finish ?? 'To be confirmed' }}</td></tr>
    <tr><td class="k">Hardware</td><td>{{ $revision?->hardware ?? 'To be confirmed' }}</td></tr>
    <tr><td class="k">Design status</td><td>
        @if ($revision?->approved_at)
            <span class="chip chip-ok">Approved</span> by {{ $revision->approved_by_name }} on {{ $revision->approved_at->format('M j, Y') }}
        @else
            <span class="chip chip-warn">Awaiting approval</span>
        @endif
    </td></tr>
    <tr><td class="k">Designer</td><td>{{ $order->designer?->name ?? 'Unassigned' }}</td></tr>
    <tr><td class="k">Workshop</td><td>{{ $order->schedule ? $order->schedule->bay->label().' · '.$order->schedule->start_date->format('M j').' – '.$order->schedule->end_date->format('M j, Y') : 'Not yet scheduled' }}</td></tr>
    <tr><td class="k">Requested delivery</td><td>{{ $order->requested_delivery_date->format('M j, Y') }}</td></tr>
</table>

<h2>Client brief</h2>
<div class="box">{!! nl2br(e($order->specifications)) !!}</div>

@if ($order->materials->isNotEmpty())
    <h2>Materials</h2>
    <table class="grid">
        <tr><th>SKU</th><th>Material</th><th class="right">Quantity</th></tr>
        @foreach ($order->materials as $line)
            <tr><td class="mono">{{ $line->material->sku }}</td><td>{{ $line->material->name }}</td><td class="right mono">{{ $line->material->formatQty($line->quantity) }}</td></tr>
        @endforeach
    </table>
@endif

<h2>Revision history</h2>
<table class="grid">
    <tr><th style="width:60px;">Rev</th><th>Change</th><th class="right" style="width:90px;">Date</th></tr>
    @forelse ($order->revisions as $rev)
        <tr><td class="mono">Rev {{ $rev->revision }}</td><td>{{ $rev->summary }}</td><td class="right">{{ $rev->created_at->format('M j, Y') }}</td></tr>
    @empty
        <tr><td colspan="3" class="muted">No revisions yet.</td></tr>
    @endforelse
</table>
</body></html>
