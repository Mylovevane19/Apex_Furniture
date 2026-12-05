<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\User;
use App\Models\WorkshopBay;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Employee profiles: sales managers, designers, craftsmen, accountants (and admins).
 */
class StaffController extends Controller
{
    public function create(): View
    {
        return view('staff.form', $this->formData(new User(['role' => Role::Craftsman, 'is_active' => true])));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $user = DB::transaction(function () use ($data) {
            $user = User::create(collect($data)->except('lead_bay_id')->all());
            $this->assignBay($user, $data['lead_bay_id'] ?? null);

            return $user;
        });

        return redirect()->route('directory.index')->with('status', "{$user->name} added as {$user->role->label()}.");
    }

    public function edit(User $user): View
    {
        abort_if($user->role === Role::Client, 404);

        return view('staff.form', $this->formData($user));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        abort_if($user->role === Role::Client, 404);
        $data = $this->validated($request, $user);

        if ($user->is($request->user()) && ($data['role'] !== Role::Admin->value || ! $data['is_active'])) {
            return back()->withInput()->withErrors(['role' => 'You cannot remove your own administrator access.']);
        }

        if (empty($data['password'])) {
            unset($data['password']);
        }

        DB::transaction(function () use ($user, $data) {
            $user->update(collect($data)->except('lead_bay_id')->all());
            $this->assignBay($user, $data['lead_bay_id'] ?? null);
        });

        return redirect()->route('directory.index')->with('status', "{$user->name}'s profile updated.");
    }

    private function validated(Request $request, ?User $user = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160', Rule::unique('users')->ignore($user)],
            'role' => ['required', Rule::in(array_map(fn (Role $r) => $r->value, Role::staff()))],
            'job_title' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40'],
            'password' => [$user ? 'nullable' : 'required', Password::min(10)],
            'lead_bay_id' => ['nullable', 'exists:workshop_bays,id'],
        ]);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }

    private function assignBay(User $user, ?string $bayId): void
    {
        WorkshopBay::where('lead_craftsman_id', $user->id)->update(['lead_craftsman_id' => null]);

        if ($bayId && $user->role === Role::Craftsman) {
            WorkshopBay::whereKey($bayId)->update(['lead_craftsman_id' => $user->id]);
        }
    }

    private function formData(User $user): array
    {
        return [
            'user' => $user,
            'roles' => Role::staff(),
            'bays' => WorkshopBay::with('leadCraftsman')->orderBy('code')->get(),
            'leadBayId' => WorkshopBay::where('lead_craftsman_id', $user->id)->value('id'),
        ];
    }
}
