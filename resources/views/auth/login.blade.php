<x-guest-layout title="Sign in">
    <x-slot:aside>
        <div class="flex flex-col gap-6">
            <h2 class="font-headline text-headline-lg text-on-primary text-balance">
                Every custom piece, from CAD revision to installation, in one workspace.
            </h2>
            <p class="font-body text-body-md text-on-primary-container max-w-md">
                Sign in to inspect workshop bay schedules, approve shop drawings, or manage corporate milestone invoices.
            </p>
        </div>

        @php $showcase = \App\Models\Order::with('client', 'schedule.bay')->where('stage', 'in_production')->orderBy('requested_delivery_date')->first(); @endphp
        @if ($showcase)
            <div class="bg-primary-container border border-on-primary-container rounded-lg p-5 flex flex-col gap-3">
                <div class="flex items-center justify-between gap-3">
                    <span class="font-mono text-mono-md text-on-primary-container">{{ $showcase->reference }}</span>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-surface-container-lowest text-primary">
                        <span class="font-label text-label-sm">{{ $showcase->stage->label() }}</span>
                    </span>
                </div>
                <div class="flex flex-col gap-0.5">
                    <span class="font-body text-title-md text-on-primary">{{ $showcase->title }}</span>
                    <span class="font-body text-body-sm text-on-primary-container">{{ $showcase->client->organization }} • Workshop Bay {{ $showcase->schedule?->bay->code ?? '—' }}</span>
                </div>
                <div class="w-full h-2 rounded-full bg-primary overflow-hidden">
                    <div class="h-full rounded-full bg-on-primary-container" style="width: {{ $showcase->stage->step() * 25 }}%"></div>
                </div>
            </div>
        @endif
    </x-slot:aside>

    <div class="flex flex-col gap-1.5">
        <h1 class="font-headline text-headline-md text-on-surface">Sign in to your workspace</h1>
        <p class="font-body text-body-md text-on-surface-variant">Access your corporate client portal or internal operations console.</p>
    </div>

    <div role="tablist" aria-label="Workspace role" class="grid grid-cols-2 gap-2 p-1 rounded-md bg-surface-container-low border border-outline-variant" data-tabs>
        <button type="button" role="tab" aria-selected="true" data-placeholder="elena@meridianlegal.com"
                class="px-3 py-2 rounded-sm font-label text-label-md transition-colors duration-state-change cursor-pointer aria-selected:bg-surface-container-lowest aria-selected:text-on-surface aria-selected:border aria-selected:border-outline-variant text-on-surface-variant hover:text-on-surface">
            Corporate client
        </button>
        <button type="button" role="tab" aria-selected="false" data-placeholder="you@apexatelier.com"
                class="px-3 py-2 rounded-sm font-label text-label-md transition-colors duration-state-change cursor-pointer aria-selected:bg-surface-container-lowest aria-selected:text-on-surface aria-selected:border aria-selected:border-outline-variant text-on-surface-variant hover:text-on-surface">
            Atelier staff
        </button>
    </div>

    <x-flash />

    <form method="POST" action="{{ route('login') }}" class="flex flex-col gap-5">
        @csrf
        <label class="flex flex-col gap-1.5">
            <span class="field-label">Work email</span>
            <input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email" placeholder="elena@meridianlegal.com" class="field" data-tab-placeholder>
        </label>

        <div class="flex flex-col gap-1.5">
            <label for="login-password" class="field-label">Password</label>
            <div class="relative flex items-center">
                <input id="login-password" type="password" name="password" required autocomplete="current-password" placeholder="Enter your password" class="field pr-10">
                <button type="button" aria-label="Toggle password visibility" data-password-toggle="#login-password" class="absolute right-3 text-on-surface-variant hover:text-on-surface cursor-pointer">
                    <i class="fa-regular fa-eye" aria-hidden="true"></i>
                </button>
            </div>
        </div>

        <label class="flex items-center gap-2.5 cursor-pointer">
            <input type="checkbox" name="remember" value="1" checked class="w-4 h-4 rounded-sm">
            <span class="font-body text-body-sm text-on-surface-variant">Keep me signed in on this workstation</span>
        </label>

        <button type="submit" class="btn-primary w-full py-3">Sign in to portal</button>
    </form>

    <div class="pt-4 border-t border-outline-variant flex items-center justify-center gap-1.5">
        <span class="font-body text-body-sm text-on-surface-variant">New corporate client?</span>
        <a href="{{ route('register') }}" class="font-label text-label-md text-primary hover:text-primary-container">Register your organization</a>
    </div>

    @if ($demoUsers->isNotEmpty())
        <section aria-labelledby="demo-accounts" class="flex flex-col gap-3 p-4 rounded-md bg-surface-container-low border border-outline-variant">
            <div class="flex flex-wrap items-baseline justify-between gap-2">
                <h2 id="demo-accounts" class="font-label text-label-lg text-on-surface">Test accounts</h2>
                <span class="font-body text-body-sm text-on-surface-variant">Password for all: <code class="font-mono text-mono-md text-on-surface">{{ $demoPassword }}</code></span>
            </div>
            <p class="font-body text-body-sm text-on-surface-variant">Click an account to fill in the form, then press <strong>Sign in</strong>.</p>
            <ul class="flex flex-col divide-y divide-outline-variant">
                @foreach ($demoUsers as $demo)
                    <li>
                        <button type="button" data-demo-login="{{ $demo->email }}" data-demo-password="{{ $demoPassword }}"
                                class="w-full py-2 flex items-center justify-between gap-3 text-left cursor-pointer rounded-sm hover:bg-surface-container transition-colors duration-state-change">
                            <span class="flex flex-col min-w-0">
                                <span class="font-label text-label-md text-on-surface">{{ $demo->role->label() }} <span class="font-body text-body-sm text-on-surface-variant">— {{ $demo->name }}{{ $demo->client ? ', '.$demo->client->organization : '' }}</span></span>
                                <span class="font-mono text-body-sm text-on-surface-variant break-all">{{ $demo->email }}</span>
                            </span>
                            <i class="fa-solid fa-arrow-right-to-bracket text-primary" aria-hidden="true"></i>
                        </button>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</x-guest-layout>
