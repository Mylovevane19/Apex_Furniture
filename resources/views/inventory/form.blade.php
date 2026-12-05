@php $editing = $material->exists; @endphp
<x-app-layout :title="$editing ? 'Edit '.$material->sku : 'Add material'" subtitle="Raw materials, hardware and finishes tracked against reorder levels">
    <section class="card p-6 max-w-3xl">
        <form method="POST" action="{{ $editing ? route('materials.update', $material) : route('materials.store') }}" class="grid grid-cols-1 md:grid-cols-2 gap-5">
            @csrf @if ($editing) @method('PUT') @endif
            <label class="flex flex-col gap-1.5">
                <span class="field-label">SKU</span>
                <input type="text" name="sku" required value="{{ old('sku', $material->sku) }}" placeholder="MAT-WNT-084" class="field font-mono">
            </label>
            <label class="flex flex-col gap-1.5">
                <span class="field-label">Category</span>
                <select name="category" class="field">
                    @foreach (\App\Models\Material::CATEGORIES as $category)
                        <option @selected(old('category', $material->category) === $category)>{{ $category }}</option>
                    @endforeach
                </select>
            </label>
            <label class="flex flex-col gap-1.5 md:col-span-2">
                <span class="field-label">Material &amp; spec</span>
                <input type="text" name="name" required value="{{ old('name', $material->name) }}" placeholder="American Black Walnut 8/4 Kiln-Dried" class="field">
            </label>
            <label class="flex flex-col gap-1.5">
                <span class="field-label">Unit</span>
                <input type="text" name="unit" required value="{{ old('unit', $material->unit) }}" placeholder="bd ft, lin ft, pcs, tins" class="field">
            </label>
            <label class="flex flex-col gap-1.5">
                <span class="field-label">Unit cost ($)</span>
                <input type="number" name="unit_cost" step="0.01" min="0" required value="{{ old('unit_cost', $material->unit_cost ?? 0) }}" class="field tabular-nums">
            </label>
            <label class="flex flex-col gap-1.5">
                <span class="field-label">On hand</span>
                <input type="number" name="on_hand" step="0.01" min="0" required value="{{ old('on_hand', $material->on_hand ?? 0) }}" class="field tabular-nums">
            </label>
            <label class="flex flex-col gap-1.5">
                <span class="field-label">Reorder level</span>
                <input type="number" name="reorder_level" step="0.01" min="0" required value="{{ old('reorder_level', $material->reorder_level ?? 0) }}" class="field tabular-nums">
            </label>
            <div class="md:col-span-2 flex justify-end gap-3 pt-4 border-t border-outline-variant">
                <a href="{{ route('materials.index') }}" class="btn-secondary">Cancel</a>
                <button type="submit" class="btn-primary">{{ $editing ? 'Save material' : 'Add material' }}</button>
            </div>
        </form>
    </section>
</x-app-layout>
