<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ClientController extends Controller
{
    public function create(): View
    {
        return view('clients.form', ['client' => new Client]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $client = DB::transaction(function () use ($data) {
            $client = Client::create(collect($data)->except('portal_password')->all());
            $this->grantPortalAccess($client, $data);

            return $client;
        });

        return redirect()->route('clients.show', $client)->with('status', "{$client->organization} registered.");
    }

    public function show(Client $client): View
    {
        $client->load(['orders.productLine', 'users']);
        $invoices = Invoice::whereIn('order_id', $client->orders->pluck('id'))->with('order')->withSum('payments', 'amount')->orderByDesc('issued_on')->get();

        return view('clients.show', [
            'client' => $client,
            'invoices' => $invoices,
            'lifetimeValue' => $client->orders->sum('contract_value'),
            'paid' => $invoices->sum(fn (Invoice $i) => $i->paid()),
            'outstanding' => $invoices->sum(fn (Invoice $i) => max(0, $i->balance())),
        ]);
    }

    public function edit(Client $client): View
    {
        return view('clients.form', compact('client'));
    }

    public function update(Request $request, Client $client): RedirectResponse
    {
        $data = $this->validated($request, $client);

        DB::transaction(function () use ($client, $data) {
            $client->update(collect($data)->except('portal_password')->all());
            $this->grantPortalAccess($client, $data);
        });

        return redirect()->route('clients.show', $client)->with('status', "{$client->organization} updated.");
    }

    private function validated(Request $request, ?Client $client = null): array
    {
        $portalUser = $client?->users()->where('role', Role::Client->value)->first();

        $emailRules = ['required', 'email', 'max:160', Rule::unique('clients')->ignore($client)];
        if ($request->filled('portal_password')) {
            // The portal login uses the contact email, so it must not clash with another user.
            $emailRules[] = Rule::unique('users', 'email')->ignore($portalUser);
        }

        return $request->validate([
            'organization' => ['required', 'string', 'max:120'],
            'contact_name' => ['required', 'string', 'max:120'],
            'email' => $emailRules,
            'phone' => ['nullable', 'string', 'max:40'],
            'industry' => ['nullable', 'string', 'max:80'],
            'address' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'portal_password' => ['nullable', Password::min(10)],
        ]);
    }

    /** Optionally create (or reset) the client's portal login. */
    private function grantPortalAccess(Client $client, array $data): void
    {
        if (empty($data['portal_password'])) {
            return;
        }

        User::updateOrCreate(
            ['client_id' => $client->id, 'role' => Role::Client->value],
            [
                'name' => $client->contact_name,
                'email' => $client->email,
                'password' => $data['portal_password'],
                'job_title' => 'Procurement',
                'is_active' => true,
            ],
        );
    }
}
