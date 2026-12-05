<?php

namespace App\Http\Controllers;

use App\Enums\OrderStage;
use App\Enums\Role;
use App\Models\Invoice;
use App\Models\Material;
use App\Models\Order;
use App\Models\Payment;
use App\Services\CapacityPlanner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, CapacityPlanner $planner): View|RedirectResponse
    {
        $user = $request->user();

        return match ($user->role) {
            Role::Client => redirect()->route('portal.index'),
            Role::Designer, Role::Craftsman => redirect()->route('workshop.index'),
            default => $this->executive($request, $planner),
        };
    }

    private function executive(Request $request, CapacityPlanner $planner): View
    {
        $today = now()->startOfDay();

        // Daily sales orders.
        $todayOrders = Order::whereDate('created_at', $today)->get(['id', 'contract_value']);
        $yesterdayCount = Order::whereDate('created_at', $today->copy()->subDay())->count();

        // Craftsman workload: booked vs. available hours this working week across all bays.
        $bayLoad = $planner->weeklyLoad();
        $weekBooked = array_sum(array_column($bayLoad, 'booked'));
        $weekCapacity = array_sum(array_column($bayLoad, 'capacity'));

        // Pending invoices (outstanding balance).
        $openInvoices = Invoice::with('order')->withSum('payments', 'amount')->get()->filter(fn (Invoice $i) => $i->balance() > 0);
        $pendingAmount = $openInvoices->sum(fn (Invoice $i) => $i->balance());
        $pendingClients = $openInvoices->map(fn (Invoice $i) => $i->order->client_id)->unique()->count();

        // Monthly revenue (cash received) for the last six months.
        $months = collect(range(5, 0))->map(fn (int $back) => now()->startOfMonth()->subMonths($back));
        $revenue = $months->map(fn (Carbon $m) => [
            'label' => $m->format('M'),
            'month' => $m,
            'total' => (float) Payment::whereBetween('paid_on', [$m->copy()->startOfMonth(), $m->copy()->endOfMonth()])->sum('amount'),
        ]);
        $thisMonth = $revenue->last()['total'];
        // Compare month-to-date with the same days of last month, not with a whole month.
        $lastMonthStart = now()->startOfMonth()->subMonthNoOverflow();
        $lastMonth = (float) Payment::whereBetween('paid_on', [
            $lastMonthStart, $lastMonthStart->copy()->addDays(now()->day - 1)->min($lastMonthStart->copy()->endOfMonth()),
        ])->sum('amount');
        $maxRevenue = max(1, $revenue->max('total'));

        $activeOrders = Order::active()
            ->with(['client', 'schedule.bay'])
            ->orderBy('requested_delivery_date')
            ->limit(6)
            ->get();

        $stockAlerts = Material::withReserved()->get()
            ->filter(fn (Material $m) => $m->status() !== 'in_stock')
            ->sortBy(fn (Material $m) => $m->status() === 'stockout' ? 0 : 1)
            ->values();

        $stageCounts = Order::selectRaw('stage, count(*) as total')->groupBy('stage')->pluck('total', 'stage');

        return view('dashboard.executive', [
            'todayCount' => $todayOrders->count(),
            'todayValue' => $todayOrders->sum('contract_value'),
            'deltaOrders' => $todayOrders->count() - $yesterdayCount,
            'weekBooked' => $weekBooked,
            'weekCapacity' => $weekCapacity,
            'pendingAmount' => $pendingAmount,
            'pendingCount' => $openInvoices->count(),
            'pendingClients' => $pendingClients,
            'revenue' => $revenue,
            'maxRevenue' => $maxRevenue,
            'thisMonth' => $thisMonth,
            'revenueDelta' => $lastMonth > 0 ? ($thisMonth - $lastMonth) / $lastMonth : null,
            'lastMonthLabel' => now()->subMonthNoOverflow()->format('M').' 1–'.now()->day,
            'activeOrders' => $activeOrders,
            'bayLoad' => $bayLoad,
            'stockAlerts' => $stockAlerts,
            'stageCounts' => $stageCounts,
            'overdueCount' => Order::active()->whereNotIn('stage', [OrderStage::ReadyForDelivery->value])
                ->whereDate('requested_delivery_date', '<', $today)->count(),
        ]);
    }
}
