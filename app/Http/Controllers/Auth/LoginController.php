<?php

namespace App\Http\Controllers\Auth;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    /** Shared password of the seeded demo accounts listed under the sign-in form. */
    public const DEMO_PASSWORD = 'password';

    public function create(): View
    {
        $demoUsers = collect();

        // Listed only when enabled (local by default) so a live site never shows logins.
        if (config('app.demo_logins')) {
            $order = array_map(fn (Role $r) => $r->value, Role::cases());
            $demoUsers = User::with('client')
                ->where('is_active', true)
                ->where(fn ($q) => $q->where('email', 'like', '%@apexatelier.com')->orWhereIn('email', [
                    'elena@meridianlegal.com', 'marcus@horizonhealth.com', 'priya@sterlingfinancial.com',
                ]))
                ->orderBy('id')
                ->get()
                ->sortBy(fn (User $u) => array_search($u->role->value, $order, true))
                ->values();
        }

        return view('auth.login', ['demoUsers' => $demoUsers, 'demoPassword' => self::DEMO_PASSWORD]);
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt([...$credentials, 'is_active' => true], $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => 'These credentials do not match an active Apex Atelier account.',
            ]);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
