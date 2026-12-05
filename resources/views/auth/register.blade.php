<x-guest-layout title="Create a client account">
    <x-slot:aside>
        <div class="flex flex-col gap-6">
            <h2 class="font-headline text-headline-lg text-on-primary text-balance">
                Commission commercial interiors with real-time workshop visibility.
            </h2>
            <ul class="flex flex-col gap-4">
                @foreach (['Approve CAD blueprints & finish samples online', 'Follow every order from design approval to delivery', 'Download corporate invoices & payment receipts'] as $point)
                    <li class="flex items-center gap-3">
                        <i class="fa-solid fa-circle-check text-on-primary-container" aria-hidden="true"></i>
                        <span class="font-body text-body-md text-on-primary-container">{{ $point }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
        <div class="border-t border-on-primary-container pt-6 flex items-center justify-between gap-4">
            <span class="font-body text-body-sm text-on-primary-container">Need an internal staff account?</span>
            <span class="font-mono text-mono-md text-on-primary">ops@apexatelier.com</span>
        </div>
    </x-slot:aside>

    <div class="flex flex-col gap-1.5">
        <h1 class="font-headline text-headline-md text-on-surface">Create a client account</h1>
        <p class="font-body text-body-md text-on-surface-variant">Register your organization to request custom quotes and track active orders.</p>
    </div>

    <x-flash />

    <form method="POST" action="{{ route('register') }}" class="flex flex-col gap-4">
        @csrf
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <label class="flex flex-col gap-1.5">
                <span class="field-label">First name</span>
                <input type="text" name="first_name" value="{{ old('first_name') }}" required autocomplete="given-name" placeholder="Elena" class="field">
            </label>
            <label class="flex flex-col gap-1.5">
                <span class="field-label">Last name</span>
                <input type="text" name="last_name" value="{{ old('last_name') }}" required autocomplete="family-name" placeholder="Rostova" class="field">
            </label>
        </div>

        <label class="flex flex-col gap-1.5">
            <span class="field-label">Organization name</span>
            <input type="text" name="organization" value="{{ old('organization') }}" required autocomplete="organization" placeholder="Meridian Legal Group" class="field">
        </label>

        <label class="flex flex-col gap-1.5">
            <span class="field-label">Work email</span>
            <input type="email" name="email" value="{{ old('email') }}" required autocomplete="email" placeholder="elena@meridianlegal.com" class="field">
        </label>

        <label class="flex flex-col gap-1.5">
            <span class="field-label">Account type</span>
            <select name="account_type" class="field">
                <option value="procurement" @selected(old('account_type') === 'procurement')>Corporate client / procurement</option>
                <option value="partner" @selected(old('account_type') === 'partner')>Architect / interior partner</option>
            </select>
        </label>

        <div class="flex flex-col gap-1.5">
            <label for="register-password" class="field-label">Password</label>
            <div class="relative flex items-center">
                <input id="register-password" type="password" name="password" required autocomplete="new-password" placeholder="Minimum 10 characters" class="field pr-10">
                <button type="button" aria-label="Toggle password visibility" data-password-toggle="#register-password" class="absolute right-3 text-on-surface-variant hover:text-on-surface cursor-pointer">
                    <i class="fa-regular fa-eye" aria-hidden="true"></i>
                </button>
            </div>
        </div>

        <label class="flex items-start gap-2.5 cursor-pointer pt-1">
            <input type="checkbox" name="terms" value="1" @checked(old('terms')) class="mt-0.5 w-4 h-4 rounded-sm">
            <span class="font-body text-body-sm text-on-surface-variant">I agree to the Apex Atelier commercial terms and corporate privacy policy.</span>
        </label>

        <button type="submit" class="btn-primary w-full py-3">Create organization account</button>
    </form>

    <div class="pt-4 border-t border-outline-variant flex items-center justify-center gap-1.5">
        <span class="font-body text-body-sm text-on-surface-variant">Already have an account?</span>
        <a href="{{ route('login') }}" class="font-label text-label-md text-primary hover:text-primary-container">Sign in</a>
    </div>
</x-guest-layout>
