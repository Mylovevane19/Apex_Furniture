<?php

namespace App\Http\Controllers;

use App\Models\Material;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MaterialController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', Rule::in(Material::CATEGORIES)],
        ]);

        $materials = Material::withReserved()
            ->when($filters['q'] ?? null, fn ($q, $t) => $q->where(fn ($w) => $w->where('sku', 'like', "%{$t}%")->orWhere('name', 'like', "%{$t}%")))
            ->when($filters['category'] ?? null, fn ($q, $c) => $q->where('category', $c))
            ->orderBy('category')->orderBy('sku')
            ->get();

        $all = Material::withReserved()->get();
        $timber = $all->where('unit', 'bd ft');

        return view('inventory.index', [
            'materials' => $materials,
            'filters' => $filters,
            'timberOnHand' => $timber->sum('on_hand'),
            'timberReserved' => $timber->sum(fn (Material $m) => $m->reserved()),
            'alerts' => $all->filter(fn (Material $m) => $m->status() !== 'in_stock')->values(),
            'stockValue' => $all->sum(fn (Material $m) => $m->on_hand * $m->unit_cost),
            'skuCount' => $all->count(),
        ]);
    }

    public function export(): StreamedResponse
    {
        $materials = Material::withReserved()->orderBy('category')->orderBy('sku')->get();

        return response()->streamDownload(function () use ($materials) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['SKU', 'Material', 'Category', 'Unit', 'On hand', 'Reserved', 'Available', 'Reorder level', 'Unit cost', 'Status']);
            foreach ($materials as $m) {
                fputcsv($out, [$m->sku, $m->name, $m->category, $m->unit, $m->on_hand, $m->reserved(), $m->available(), $m->reorder_level, $m->unit_cost, $m->statusLabel()]);
            }
            fclose($out);
        }, 'apex-stock-sheet-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv']);
    }

    public function create(): View
    {
        return view('inventory.form', ['material' => new Material]);
    }

    public function store(Request $request): RedirectResponse
    {
        $material = Material::create($this->validated($request));

        return redirect()->route('materials.index')->with('status', "{$material->sku} added to inventory.");
    }

    public function edit(Material $material): View
    {
        return view('inventory.form', compact('material'));
    }

    public function update(Request $request, Material $material): RedirectResponse
    {
        $material->update($this->validated($request, $material));

        return redirect()->route('materials.index')->with('status', "{$material->sku} updated.");
    }

    /** Record a supplier delivery. */
    public function restock(Request $request, Material $material): RedirectResponse
    {
        $data = $request->validate(['quantity' => ['required', 'numeric', 'min:0.01', 'max:1000000']]);
        $material->increment('on_hand', $data['quantity']);

        return back()->with('status', "Received {$material->formatQty((float) $data['quantity'])} of {$material->name}.");
    }

    private function validated(Request $request, ?Material $material = null): array
    {
        return $request->validate([
            'sku' => ['required', 'string', 'max:32', 'alpha_dash', Rule::unique('materials')->ignore($material)],
            'name' => ['required', 'string', 'max:160'],
            'category' => ['required', Rule::in(Material::CATEGORIES)],
            'unit' => ['required', 'string', 'max:16'],
            'on_hand' => ['required', 'numeric', 'min:0'],
            'reorder_level' => ['required', 'numeric', 'min:0'],
            'unit_cost' => ['required', 'numeric', 'min:0'],
        ]);
    }
}
