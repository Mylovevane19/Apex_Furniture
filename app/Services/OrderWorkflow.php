<?php

namespace App\Services;

use App\Enums\OrderStage;
use App\Enums\Role;
use App\Models\Order;
use App\Models\StageUpdate;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Who may move an order to which production stage, and the side effects of doing so.
 */
class OrderWorkflow
{
    /** @return list<OrderStage> */
    public function allowedTargets(Order $order, User $user): array
    {
        $current = $order->stage;
        $next = $current->next();
        $prev = $current->previous();

        $targets = match ($user->role) {
            Role::Admin => array_values(array_filter(OrderStage::cases(), fn ($s) => $s !== $current)),

            // Designers sign off the design; they may also re-open it from early production.
            Role::Designer => $order->designer_id === $user->id
                ? array_values(array_filter([
                    $current === OrderStage::DesignPending ? OrderStage::DesignApproved : null,
                    in_array($current, [OrderStage::DesignApproved, OrderStage::InProduction], true) ? OrderStage::DesignPending : null,
                ]))
                : [],

            // Craftsmen move the build forward through the workshop, or send a failed QC back.
            Role::Craftsman => $order->craftsman_id === $user->id
                ? array_values(array_filter([
                    in_array($current, [OrderStage::DesignApproved, OrderStage::InProduction, OrderStage::QualityCheck], true) ? $next : null,
                    $current === OrderStage::QualityCheck ? $prev : null,
                ]))
                : [],

            // Sales hand over finished pieces to the client.
            Role::SalesManager => $current === OrderStage::ReadyForDelivery ? [OrderStage::Delivered] : [],

            default => [],
        };

        return $targets;
    }

    public function transition(Order $order, OrderStage $to, User $user, ?string $note = null): void
    {
        if (! in_array($to, $this->allowedTargets($order, $user), true)) {
            throw ValidationException::withMessages(['stage' => "You cannot move {$order->reference} to “{$to->label()}”."]);
        }

        if ($to->step() >= OrderStage::DesignApproved->step() && $to !== OrderStage::DesignPending && ! $order->revisions()->exists()) {
            throw ValidationException::withMessages(['stage' => 'Upload at least one blueprint revision before approving the design.']);
        }

        DB::transaction(function () use ($order, $to, $user, $note) {
            $from = $order->stage;

            // Starting production consumes the reserved materials from stock.
            if ($to === OrderStage::InProduction) {
                foreach ($order->materials()->whereNull('consumed_at')->with('material')->get() as $line) {
                    $line->material->decrement('on_hand', $line->quantity);
                    $line->update(['consumed_at' => now()]);
                }
            }

            if ($to === OrderStage::DesignApproved && ($revision = $order->latestRevision) && ! $revision->approved_at) {
                $revision->update(['approved_at' => now(), 'approved_by_name' => $user->name]);
            }

            $order->update([
                'stage' => $to,
                'delivered_at' => $to === OrderStage::Delivered ? now() : null,
            ]);

            StageUpdate::create([
                'order_id' => $order->id,
                'user_id' => $user->id,
                'from_stage' => $from,
                'to_stage' => $to,
                'note' => $note,
            ]);
        });
    }
}
