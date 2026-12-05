<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Apex Atelier — Custom Commercial Furniture &amp; Production Portal</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-surface text-on-surface font-body antialiased">
<div class="min-h-screen flex flex-col">
    <header class="border-b border-outline-variant bg-surface">
        <div class="max-w-7xl mx-auto px-gutter-lg py-4 flex items-center justify-between gap-6">
            <a href="#top" class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-md bg-primary text-on-primary flex items-center justify-center">
                    <i class="fa-solid fa-couch text-title-md" aria-hidden="true"></i>
                </div>
                <div class="flex flex-col">
                    <span class="font-headline text-title-md text-on-surface">Apex Atelier</span>
                    <span class="font-body text-body-sm text-on-surface-variant">Commercial Interiors</span>
                </div>
            </a>
            <nav aria-label="Primary site navigation" class="hidden md:flex items-center gap-8">
                @foreach (['capabilities' => 'Capabilities', 'workflow' => 'Production', 'portals' => 'Client portal', 'commission' => 'Commission'] as $anchor => $label)
                    <a href="#{{ $anchor }}" class="font-label text-label-lg text-on-surface-variant hover:text-on-surface transition-colors duration-state-change">{{ $label }}</a>
                @endforeach
            </nav>
            <div class="flex items-center gap-3">
                @auth
                    <a href="{{ route('dashboard') }}" class="btn-primary">Open workspace</a>
                @else
                    <a href="{{ route('login') }}" class="btn-secondary">Sign in</a>
                    <a href="{{ route('register') }}" class="btn-primary hidden sm:inline-flex">Request quote</a>
                @endauth
            </div>
        </div>
    </header>

    <main id="top" class="flex-1 flex flex-col">
        {{-- Hero --}}
        <section class="max-w-7xl mx-auto w-full px-gutter-lg py-12 lg:py-16">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-center">
                <div class="lg:col-span-6 flex flex-col gap-6">
                    <div class="inline-flex items-center gap-2 self-start px-3 py-1 rounded-full bg-surface-container-low border border-outline-variant">
                        <i class="fa-solid fa-compass-drafting text-secondary text-body-sm" aria-hidden="true"></i>
                        <span class="font-label text-label-md text-on-surface">Apex Custom Furniture &amp; Commercial Interiors Ltd</span>
                    </div>
                    <h1 class="font-headline text-display-lg-mobile md:text-display-lg text-on-surface text-balance">
                        Bespoke commercial furniture, tracked from blueprint to installation.
                    </h1>
                    <p class="font-body text-body-lg text-on-surface-variant text-pretty max-w-prose">
                        Commission architectural boardroom tables, reception credenzas, and acoustic paneling with live workshop scheduling, CAD revision sign-off, and milestone invoicing.
                    </p>
                    <div class="flex flex-wrap items-center gap-4 pt-2">
                        <a href="{{ route('register') }}" class="btn-primary py-3">
                            <i class="fa-solid fa-plus text-title-md" aria-hidden="true"></i>
                            <span>Start commercial order</span>
                        </a>
                        <a href="{{ route('login') }}" class="btn-secondary">
                            <i class="fa-solid fa-arrow-right-to-bracket text-primary" aria-hidden="true"></i>
                            <span>Open client portal</span>
                        </a>
                    </div>
                    <div class="grid grid-cols-3 gap-6 pt-6 border-t border-outline-variant">
                        @foreach (['420+' => 'Corporate suites built', '98.4%' => 'On-schedule delivery', '14 days' => 'Avg. workshop turnaround'] as $figure => $caption)
                            <div class="flex flex-col gap-1">
                                <span class="font-headline text-headline-md text-on-surface tabular-nums">{{ $figure }}</span>
                                <span class="font-body text-body-sm text-on-surface-variant">{{ $caption }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="lg:col-span-6">
                    <div class="card rounded-xl p-4 flex flex-col gap-4">
                        <div class="w-full h-96 rounded-lg overflow-hidden">
                            <x-furniture-art kind="credenza" class="w-full h-full" preserveAspectRatio="xMidYMid slice" aria-label="Custom American black walnut commercial credenza with brass inlay" />
                        </div>
                        <div class="flex items-center justify-between gap-4 px-2 py-1">
                            <div class="flex flex-col gap-0.5">
                                <span class="font-body text-title-md text-on-surface">Meridian Reception Credenza</span>
                                <span class="font-body text-body-sm text-on-surface-variant">Kiln-dried black walnut • Brushed brass channel</span>
                            </div>
                            <span class="chip bg-success-container text-on-success-container">
                                <i class="fa-solid fa-circle-check text-label-sm" aria-hidden="true"></i> Delivered
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- Capabilities bento --}}
        <section id="capabilities" class="bg-surface-container-low border-y border-outline-variant py-14">
            <div class="max-w-7xl mx-auto px-gutter-lg flex flex-col gap-8">
                <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
                    <div class="flex flex-col gap-2 max-w-2xl">
                        <h2 class="font-headline text-headline-lg-mobile md:text-headline-lg text-on-surface">One connected workshop and client platform</h2>
                        <p class="font-body text-body-md text-on-surface-variant">Every custom order links sales capacity intake, CAD blueprint revisions, hardwood reservations, and corporate invoicing.</p>
                    </div>
                    <a href="#workflow" class="inline-flex items-center gap-2 font-label text-label-lg text-primary hover:text-primary-container transition-colors duration-state-change">
                        <span>Explore production stages</span><i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                    </a>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">
                    <article class="lg:col-span-7 card p-6 flex flex-col justify-between gap-6">
                        <div class="flex flex-col gap-3">
                            <div class="flex items-center justify-between gap-4">
                                <span class="font-mono text-mono-md text-secondary">APX-2026-412 • REV 3</span>
                                <span class="chip bg-warning-container text-on-warning-container">CNC milling</span>
                            </div>
                            <h3 class="font-headline text-headline-sm text-on-surface">CAD blueprint approval &amp; bay tracking</h3>
                            <p class="font-body text-body-md text-on-surface-variant">Review joinery tolerances, cable-trough cutouts, and veneer grain direction before Bay A begins milling.</p>
                        </div>
                        <img src="{{ asset('images/blueprint-boardroom.svg') }}" alt="Architectural CAD blueprint for a 12-foot walnut boardroom table" class="w-full h-64 object-cover rounded-md border border-outline-variant">
                    </article>

                    <div class="lg:col-span-5 flex flex-col gap-6">
                        <article class="flex-1 card p-6 flex flex-col justify-between gap-4">
                            <div class="flex items-start justify-between gap-4">
                                <div class="w-10 h-10 rounded-md bg-surface-variant text-primary flex items-center justify-center"><i class="fa-solid fa-layer-group text-title-md" aria-hidden="true"></i></div>
                                <span class="font-mono text-mono-md text-on-surface-variant tabular-nums">4,280 bd ft</span>
                            </div>
                            <div class="flex flex-col gap-1.5">
                                <h3 class="font-headline text-title-lg text-on-surface">Reserved timber &amp; hardware</h3>
                                <p class="font-body text-body-md text-on-surface-variant">Kiln-dried black walnut, white oak veneer, and brushed brass channels are allocated to your order ID at intake.</p>
                            </div>
                        </article>
                        <article class="flex-1 card p-6 flex flex-col justify-between gap-4">
                            <div class="flex items-start justify-between gap-4">
                                <div class="w-10 h-10 rounded-md bg-secondary-container text-on-secondary-container flex items-center justify-center"><i class="fa-solid fa-file-invoice-dollar text-title-md" aria-hidden="true"></i></div>
                                <span class="font-mono text-mono-md text-on-surface-variant tabular-nums">50% deposit</span>
                            </div>
                            <div class="flex flex-col gap-1.5">
                                <h3 class="font-headline text-title-lg text-on-surface">Milestone corporate invoicing</h3>
                                <p class="font-body text-body-md text-on-surface-variant">Track 50% production deposits, ACH wire receipts, and final delivery settlement directly inside your account.</p>
                            </div>
                        </article>
                    </div>
                </div>
            </div>
        </section>

        {{-- Workflow --}}
        <section id="workflow" class="max-w-7xl mx-auto w-full px-gutter-lg py-14 flex flex-col gap-10">
            <div class="flex flex-col gap-2 max-w-xl">
                <h2 class="font-headline text-headline-md text-on-surface">Four-stage workshop cadence</h2>
                <p class="font-body text-body-md text-on-surface-variant">Every commissioned piece moves through transparent milestones visible to both project managers and corporate buyers.</p>
            </div>
            <div id="portals" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 items-stretch">
                @foreach ([
                    ['fa-compass-drafting', 'Design approved', 'Shop drawings, power grommet placements, and joinery revisions signed off by your team.'],
                    ['fa-hammer', 'In production', 'Master craftsmen mill, join, and hand-finish your piece in a dedicated workshop bay.'],
                    ['fa-magnifying-glass', 'Quality check', 'Tolerances, finish cure, and hardware fit inspected against the approved blueprint.'],
                    ['fa-truck-ramp-box', 'Ready for delivery', 'White-glove delivery and on-site installation scheduled with final invoice settlement.'],
                ] as $i => [$icon, $stageTitle, $copy])
                    <div class="h-full card p-5 flex flex-col gap-3">
                        <div class="flex items-center justify-between">
                            <i class="fa-solid {{ $icon }} text-primary text-title-lg" aria-hidden="true"></i>
                            <span class="font-label text-label-md text-on-surface-variant">Stage {{ $i + 1 }}</span>
                        </div>
                        <h3 class="font-body text-title-md text-on-surface">{{ $stageTitle }}</h3>
                        <p class="font-body text-body-sm text-on-surface-variant text-pretty">{{ $copy }}</p>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- CTA --}}
        <section id="commission" class="max-w-7xl mx-auto w-full px-gutter-lg pb-14">
            <div class="bg-primary text-on-primary rounded-xl p-8 lg:p-10 flex flex-col lg:flex-row items-start lg:items-center justify-between gap-6">
                <div class="flex flex-col gap-2 max-w-2xl">
                    <h2 class="font-headline text-headline-md text-on-primary">Ready to commission your next commercial space?</h2>
                    <p class="font-body text-body-md text-on-primary-container">Create a corporate client account to request custom quotes, or sign in to inspect active workshop orders.</p>
                </div>
                <div class="flex flex-wrap items-center gap-3">
                    <a href="{{ route('register') }}" class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-md bg-surface-container-lowest text-primary font-label text-label-lg hover:bg-surface-container-low transition-colors duration-state-change">Create client account</a>
                    <a href="{{ route('login') }}" class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-md border border-on-primary-container text-on-primary font-label text-label-lg hover:bg-primary-container transition-colors duration-state-change">Sign in</a>
                </div>
            </div>
        </section>
    </main>

    <footer class="border-t border-outline-variant bg-surface-container-low">
        <div class="max-w-7xl mx-auto px-gutter-lg py-6 flex flex-col sm:flex-row items-center justify-between gap-4">
            <span class="font-body text-body-sm text-on-surface-variant">© {{ date('Y') }} Apex Custom Furniture &amp; Commercial Interiors Ltd. All rights reserved.</span>
            <div class="flex items-center gap-6">
                <a href="{{ route('login') }}" class="font-label text-label-md text-on-surface-variant hover:text-on-surface">Client portal</a>
                <a href="{{ route('register') }}" class="font-label text-label-md text-on-surface-variant hover:text-on-surface">Register</a>
                <a href="#capabilities" class="font-label text-label-md text-on-surface-variant hover:text-on-surface">Specifications</a>
            </div>
        </div>
    </footer>
</div>
</body>
</html>
