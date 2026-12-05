@props(['title', 'subtitle' => null, 'actions' => null])
@php
    use App\Enums\Role;
    $user = auth()->user();
    $role = $user->role;
    $nav = collect([
        ['route' => 'dashboard', 'match' => 'dashboard', 'icon' => 'fa-gauge-high', 'label' => 'Executive overview', 'roles' => [Role::Admin, Role::SalesManager, Role::Accountant]],
        ['route' => 'orders.index', 'match' => 'orders.*', 'icon' => 'fa-file-invoice', 'label' => 'Sales & intake', 'roles' => [Role::Admin, Role::SalesManager, Role::Accountant]],
        ['route' => 'schedule.index', 'match' => 'schedule.*', 'icon' => 'fa-calendar-week', 'label' => 'Production schedule', 'roles' => [Role::Admin, Role::SalesManager, Role::Designer, Role::Craftsman]],
        ['route' => 'workshop.index', 'match' => 'workshop.*', 'icon' => 'fa-hammer', 'label' => 'Workshop & specs', 'roles' => [Role::Admin, Role::Designer, Role::Craftsman]],
        ['route' => 'materials.index', 'match' => 'materials.*', 'icon' => 'fa-boxes-stacked', 'label' => 'Inventory & stock', 'roles' => [Role::Admin, Role::SalesManager]],
        ['route' => 'invoices.index', 'match' => 'invoices.*', 'icon' => 'fa-credit-card', 'label' => 'Invoices & payments', 'roles' => [Role::Admin, Role::Accountant]],
        ['route' => 'directory.index', 'match' => ['directory.*', 'clients.*', 'staff.*', 'product-lines.*'], 'icon' => 'fa-users', 'label' => 'Clients & staff', 'roles' => [Role::Admin]],
    ])->filter(fn ($item) => in_array($role, $item['roles'], true));
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} · Apex Atelier</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-surface text-on-surface font-body">
<div class="min-h-screen flex flex-col lg:flex-row">
    {{-- Persistent left sidebar --}}
    <aside class="w-full lg:w-64 shrink-0 bg-surface-container-low border-b lg:border-b-0 lg:border-r border-outline-variant">
      <div class="p-6 flex flex-col justify-between gap-6 lg:sticky lg:top-0 lg:h-screen">
        <div class="flex flex-col gap-8">
            <div class="flex items-center justify-between gap-3">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-md bg-primary text-on-primary flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-couch" aria-hidden="true"></i>
                    </div>
                    <div class="flex flex-col">
                        <span class="font-headline text-title-md text-on-surface">Apex Atelier</span>
                        <span class="font-body text-body-sm text-on-surface-variant">Commercial Interiors</span>
                    </div>
                </a>
                <button type="button" class="btn-icon lg:hidden" data-toggle="#primary-nav" aria-label="Toggle navigation">
                    <i class="fa-solid fa-bars" aria-hidden="true"></i>
                </button>
            </div>

            <nav id="primary-nav" aria-label="Primary navigation" class="hidden lg:flex flex-col gap-1.5">
                @foreach ($nav as $item)
                    @php $active = request()->routeIs(...(array) $item['match']); @endphp
                    <a href="{{ route($item['route']) }}" @if ($active) aria-current="page" @endif
                       class="flex items-center gap-3 px-3.5 py-2.5 rounded-md transition-colors duration-state-change {{ $active ? 'bg-primary text-on-primary' : 'text-on-surface-variant hover:bg-surface-container' }}">
                        <i class="fa-solid {{ $item['icon'] }} fa-fw" aria-hidden="true"></i>
                        <span class="font-label text-label-lg">{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </nav>
        </div>

        <div class="hidden lg:flex pt-4 border-t border-outline-variant items-center gap-3">
            <x-avatar :user="$user" />
            <div class="flex flex-col min-w-0 flex-1">
                <span class="font-label text-label-lg text-on-surface truncate">{{ $user->name }}</span>
                <span class="font-body text-body-sm text-on-surface-variant truncate">{{ $user->job_title ?? $role->label() }}</span>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="w-9 h-9 rounded-md text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-colors duration-state-change cursor-pointer" aria-label="Sign out" title="Sign out">
                    <i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i>
                </button>
            </form>
        </div>
      </div>
    </aside>

    {{-- Main workspace --}}
    <div class="flex-1 flex flex-col min-w-0">
        <header class="px-6 lg:px-8 py-5 border-b border-outline-variant bg-surface flex flex-wrap items-center justify-between gap-4">
            <div class="flex flex-col gap-1">
                <h1 class="font-headline text-headline-md text-on-surface">{{ $title }}</h1>
                @if ($subtitle)
                    <p class="font-body text-body-sm text-on-surface-variant">{{ $subtitle }}</p>
                @endif
            </div>
            <div class="flex items-center gap-3">
                {{ $actions }}
                @if ($user->hasRole(Role::Admin, Role::SalesManager) && ! request()->routeIs('orders.create', 'orders.store', 'orders.edit', 'orders.update'))
                    <a href="{{ route('orders.create') }}" class="btn-primary">
                        <i class="fa-solid fa-plus text-title-md" aria-hidden="true"></i>
                        <span>Create custom order</span>
                    </a>
                @endif
            </div>
        </header>

        <main class="p-6 lg:p-8 flex flex-col gap-8">
            <x-flash />
            {{ $slot }}
        </main>
    </div>
</div>
</body>
</html>
