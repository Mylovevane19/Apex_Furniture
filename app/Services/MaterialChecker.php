<?php

namespace App\Services;

use App\Enums\OrderStage;
use App\Models\Material;
use App\Models\OrderMaterial;

/**
 * Verifies that requested materials can be reserved from free stock
 * (on hand minus quantities already reserved by other active orders).
 */
class MaterialChecker
{
    /**
     * @param  array<int, float>  $requested  material_id => quantity
     * @return list<array{material: Material, needed: float, on_hand: float, reserved: float, available: float, short: float, ok: bool}>
     */
    public function check(array $requested, ?int $exceptOrderId = null): array
    {
        $materials = Material::whereIn('id', array_keys($requested))->get()->keyBy('id');
        $rows = [];

        foreach ($requested as $materialId => $qty) {
            $material = $materials->get($materialId);
            if (! $material || $qty <= 0) {
                continue;
            }

            $reserved = (float) OrderMaterial::query()
                ->where('material_id', $materialId)
                ->whereNull('consumed_at')
                ->when($exceptOrderId, fn ($q) => $q->where('order_id', '!=', $exceptOrderId))
                ->whereHas('order', fn ($q) => $q->whereIn('stage', OrderStage::activeValues()))
                ->sum('quantity');

            $available = $material->on_hand - $reserved;
            $short = max(0, $qty - max(0, $available));

            $rows[] = [
                'material' => $material,
                'needed' => (float) $qty,
                'on_hand' => $material->on_hand,
                'reserved' => $reserved,
                'available' => $available,
                'short' => $short,
                'ok' => $short <= 0,
            ];
        }

        return $rows;
    }
}
