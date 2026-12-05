<?php

namespace App\Http\Controllers;

use App\Models\DesignRevision;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RevisionController extends Controller
{
    public function store(Request $request, Order $order): RedirectResponse
    {
        Gate::authorize('upload-revision', $order);

        $data = $request->validate([
            'summary' => ['required', 'string', 'max:255'],
            'dimensions' => ['nullable', 'string', 'max:120'],
            'joinery_finish' => ['nullable', 'string', 'max:120'],
            'hardware' => ['nullable', 'string', 'max:120'],
            'blueprint' => ['required', 'file', 'max:20480', 'mimes:pdf,png,jpg,jpeg,webp,svg,dwg,dxf'],
        ]);

        $file = $request->file('blueprint');
        $next = (int) $order->revisions()->max('revision') + 1;
        $path = $file->storeAs("blueprints/{$order->reference}", "rev-{$next}.".$file->getClientOriginalExtension(), 'local');

        $order->revisions()->create([
            'revision' => $next,
            'summary' => $data['summary'],
            'dimensions' => $data['dimensions'] ?? $order->latestRevision?->dimensions,
            'joinery_finish' => $data['joinery_finish'] ?? $order->latestRevision?->joinery_finish,
            'hardware' => $data['hardware'] ?? $order->latestRevision?->hardware,
            'file_path' => $path,
            'file_name' => $file->getClientOriginalName(),
            'file_mime' => $file->getMimeType(),
            'uploaded_by' => $request->user()->id,
        ]);

        return redirect()->route('workshop.index', ['order' => $order->reference])
            ->with('status', "Blueprint Rev {$next} uploaded for {$order->reference}.");
    }

    /** Stream a blueprint inline (images) or as a download (?download=1). */
    public function file(Request $request, DesignRevision $revision): StreamedResponse
    {
        Gate::authorize('view-revision', $revision);
        abort_unless($revision->file_path && Storage::disk('local')->exists($revision->file_path), 404);

        $name = "{$revision->order->reference}-rev{$revision->revision}.".pathinfo($revision->file_path, PATHINFO_EXTENSION);

        if ($request->boolean('download') || ! $revision->isPreviewable()) {
            return Storage::disk('local')->download($revision->file_path, $name);
        }

        return Storage::disk('local')->response($revision->file_path, $name, [
            'Content-Type' => $revision->file_mime,
            // SVG blueprints are user uploads: never let them run script in our origin.
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; img-src data:",
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
