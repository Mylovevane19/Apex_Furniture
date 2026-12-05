<?php

namespace App\Http\Controllers\Auth;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Self-registration is for corporate clients only. Staff accounts are
 * provisioned by the administrator from the Clients & Staff screen.
 */
class RegisterController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:60'],
            'last_name' => ['required', 'string', 'max:60'],
            'organization' => ['required', 'string', 'max:120'],
            // An organisation already on file gets its portal login from Apex operations,
            // never by self-registration (there is no email verification here).
            'email' => ['required', 'email', 'max:160', 'unique:users,email', 'unique:clients,email'],
            'account_type' => ['required', 'in:procurement,partner'],
            'password' => ['required', Password::min(10)],
            'terms' => ['accepted'],
        ], [
            'email.unique' => 'This email is already on file. Ask ops@apexatelier.com for a portal invite.',
            'terms.accepted' => 'Please accept the commercial terms to continue.',
        ]);

        $user = DB::transaction(function () use ($data) {
            $name = trim($data['first_name'].' '.$data['last_name']);

            $client = Client::create([
                'email' => $data['email'],
                'organization' => $data['organization'],
                'contact_name' => $name,
                'industry' => $data['account_type'] === 'partner' ? 'Architecture & Interiors' : null,
            ]);

            return User::create([
                'name' => $name,
                'email' => $data['email'],
                'password' => $data['password'],
                'role' => Role::Client,
                'client_id' => $client->id,
                'job_title' => $data['account_type'] === 'partner' ? 'Architect / Interior Partner' : 'Procurement',
            ]);
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('portal.index')->with('status', 'Welcome to Apex Atelier — your client portal is ready.');
    }
}
