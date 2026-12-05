@props(['title'])
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · Apex Atelier</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-surface text-on-surface font-body antialiased">
<div class="min-h-screen grid grid-cols-1 lg:grid-cols-12">
    <aside class="lg:col-span-5 bg-primary text-on-primary p-8 lg:p-12 flex flex-col justify-between gap-10">
        <a href="{{ route('home') }}" class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-md bg-primary-container text-on-primary flex items-center justify-center border border-on-primary-container">
                <i class="fa-solid fa-couch text-title-md" aria-hidden="true"></i>
            </div>
            <div class="flex flex-col">
                <span class="font-headline text-title-md text-on-primary">Apex Atelier</span>
                <span class="font-body text-body-sm text-on-primary-container">Commercial Interiors</span>
            </div>
        </a>
        {{ $aside }}
    </aside>

    <main class="lg:col-span-7 bg-surface flex items-center justify-center p-8 lg:p-12">
        <div class="w-full max-w-md flex flex-col gap-6">
            <a href="{{ route('home') }}" class="inline-flex items-center gap-2 self-start font-label text-label-md text-on-surface-variant hover:text-on-surface transition-colors duration-state-change">
                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                <span>Back to Apex Atelier</span>
            </a>
            <div class="card rounded-xl p-8 flex flex-col gap-6">
                {{ $slot }}
            </div>
        </div>
    </main>
</div>
</body>
</html>
