@php $editing = $line->exists; @endphp
<x-app-layout :title="$editing ? 'Edit '.$line->name : 'Add product category'" subtitle="Product lines group orders and drive standard lead times">
    <section class="card p-6 max-w-3xl">
        <form method="POST" action="{{ $editing ? route('product-lines.update', $line) : route('product-lines.store') }}" class="grid grid-cols-1 md:grid-cols-2 gap-5">
            @csrf @if ($editing) @method('PUT') @endif
            <label class="flex flex-col gap-1.5">
                <span class="field-label">Name</span>
                <input type="text" name="name" required value="{{ old('name', $line->name) }}" placeholder="Boardroom Tables" class="field">
            </label>
            <label class="flex flex-col gap-1.5">
                <span class="field-label">Icon</span>
                <select name="icon" class="field">
                    @foreach ($icons as $icon => $label)
                        <option value="{{ $icon }}" @selected(old('icon', $line->icon) === $icon)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label class="flex flex-col gap-1.5 md:col-span-2">
                <span class="field-label">Description</span>
                <textarea name="description" rows="3" class="field">{{ old('description', $line->description) }}</textarea>
            </label>
            <label class="flex flex-col gap-1.5">
                <span class="field-label">Active SKUs</span>
                <input type="number" name="active_skus" min="0" required value="{{ old('active_skus', $line->active_skus ?? 0) }}" class="field tabular-nums">
            </label>
            <label class="flex flex-col gap-1.5">
                <span class="field-label">Average workshop days</span>
                <input type="number" name="avg_workshop_days" min="1" required value="{{ old('avg_workshop_days', $line->avg_workshop_days) }}" class="field tabular-nums">
            </label>
            <label class="flex flex-col gap-1.5">
                <span class="field-label">Indicative base price ($)</span>
                <input type="number" name="base_price" step="0.01" min="0" required value="{{ old('base_price', $line->base_price ?? 0) }}" class="field tabular-nums">
            </label>
            <label class="flex items-center gap-2.5 self-end pb-3 cursor-pointer">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $line->is_active)) class="w-4 h-4">
                <span class="font-body text-body-md">Available for new orders</span>
            </label>
            <div class="md:col-span-2 flex justify-end gap-3 pt-4 border-t border-outline-variant">
                <a href="{{ route('directory.index') }}" class="btn-secondary">Cancel</a>
                <button type="submit" class="btn-primary">{{ $editing ? 'Save product line' : 'Add product line' }}</button>
            </div>
        </form>
    </section>
</x-app-layout>
