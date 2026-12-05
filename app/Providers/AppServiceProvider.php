<?php

namespace App\Providers;

use App\Enums\Role;
use App\Models\DesignRevision;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Order visibility: management sees everything, the workshop sees its
        // assignments, clients see only their organisation's orders.
        Gate::define('view-order', function (User $user, Order $order) {
            return match ($user->role) {
                Role::Admin, Role::SalesManager, Role::Accountant => true,
                Role::Designer => $order->designer_id === $user->id,
                Role::Craftsman => $order->craftsman_id === $user->id,
                Role::Client => $user->client_id !== null && $order->client_id === $user->client_id,
            };
        });

        Gate::define('view-revision', fn (User $user, DesignRevision $revision) => Gate::forUser($user)->allows('view-order', $revision->order));

        Gate::define('view-invoice', function (User $user, Invoice $invoice) {
            return $user->hasRole(Role::Admin, Role::Accountant, Role::SalesManager)
                || ($user->role === Role::Client && $invoice->order->client_id === $user->client_id);
        });

        Gate::define('view-payment', fn (User $user, Payment $payment) => Gate::forUser($user)->allows('view-invoice', $payment->invoice));

        Gate::define('upload-revision', fn (User $user, Order $order) => $user->isAdmin()
            || ($user->role === Role::Designer && $order->designer_id === $user->id));

        Paginator::defaultView('pagination.apex');
    }
}
