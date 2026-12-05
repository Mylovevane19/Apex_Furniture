@props(['title', 'client'])
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · Apex Atelier client portal</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-surface text-on-surface font-body">
<div class="min-h-screen flex flex-col">
    <header class="px-4 md:px-8 py-4 border-b border-outline-variant bg-surface/95 backdrop-blur flex items-center justify-between gap-3 sticky top-0 z-10">
        <a href="{{ route('portal.index') }}" class="flex items-center gap-2.5">
            <div class="w-9 h-9 rounded-md bg-primary text-on-primary flex items-center justify-center shrink-0">
                <i class="fa-solid fa-couch" aria-hidden="true"></i>
            </div>
            <div class="flex flex-col">
                <span class="font-headline text-title-md text-on-surface">Apex Atelier</span>
                <span class="font-body text-body-sm text-on-surface-variant">Client portal</span>
            </div>
        </a>
        <div class="flex items-center gap-2">
            <span class="font-label text-label-md px-3 py-1 rounded-full bg-surface-container-low border border-outline-variant text-on-surface truncate max-w-40 md:max-w-none">{{ $client->organization }}</span>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="w-9 h-9 rounded-md text-on-surface-variant hover:bg-surface-container-low hover:text-on-surface cursor-pointer" aria-label="Sign out" title="Sign out">
                    <i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i>
                </button>
            </form>
        </div>
    </header>

    <main class="w-full max-w-md md:max-w-5xl mx-auto p-4 md:p-8 flex flex-col gap-6 pb-8">
        <x-flash />
        {{ $slot }}
    </main>
</div>
</body>
</html>
