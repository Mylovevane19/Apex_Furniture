<?php

namespace App\Http\Controllers;

use App\Models\ProductLine;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductLineController extends Controller
{
    public const ICONS = [
        'fa-table' => 'Table', 'fa-door-closed' => 'Credenza', 'fa-layer-group' => 'Paneling',
        'fa-chair' => 'Seating', 'fa-couch' => 'Lounge', 'fa-box-archive' => 'Storage',
        'fa-ruler-combined' => 'Joinery', 'fa-lightbulb' => 'Lighting',
    ];

    public function create(): View
    {
        return view('product-lines.form', ['line' => new ProductLine(['icon' => 'fa-table', 'avg_workshop_days' => 14, 'is_active' => true]), 'icons' => self::ICONS]);
    }

    public function store(Request $request): RedirectResponse
    {
        $line = ProductLine::create($this->validated($request));

        return redirect()->route('directory.index')->with('status', "Product line “{$line->name}” added.");
    }

    public function edit(ProductLine $productLine): View
    {
        return view('product-lines.form', ['line' => $productLine, 'icons' => self::ICONS]);
    }

    public function update(Request $request, ProductLine $productLine): RedirectResponse
    {
        $productLine->update($this->validated($request, $productLine));

        return redirect()->route('directory.index')->with('status', "Product line “{$productLine->name}” updated.");
    }

    private function validated(Request $request, ?ProductLine $line = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('product_lines')->ignore($line)],
            'icon' => ['required', Rule::in(array_keys(self::ICONS))],
            'description' => ['nullable', 'string', 'max:1000'],
            'active_skus' => ['required', 'integer', 'min:0', 'max:10000'],
            'avg_workshop_days' => ['required', 'integer', 'min:1', 'max:365'],
            'base_price' => ['required', 'numeric', 'min:0'],
        ]);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
