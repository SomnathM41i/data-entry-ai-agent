<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($title) ? $title . ' · ' : '' }}{{ config('app.name') }}</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 font-sans text-slate-900 antialiased">
    <header class="border-b border-slate-200 bg-white/80 backdrop-blur">
        <div class="mx-auto flex h-16 max-w-6xl items-center justify-between px-4 sm:px-6">
            <a href="{{ url('/') }}" class="flex items-center gap-2.5">
                <span class="grid h-9 w-9 place-items-center rounded-xl bg-brand-600 text-white">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6M7 4h7l5 5v11a1 1 0 01-1 1H7a1 1 0 01-1-1V5a1 1 0 011-1z"/>
                    </svg>
                </span>
                <span class="font-semibold tracking-tight">Data Entry <span class="text-brand-600">AI</span></span>
            </a>

            @auth
                <div class="flex items-center gap-1 text-sm sm:gap-3">
                    <nav class="flex items-center gap-1">
                        {{-- route => [label, pages where this link counts as active] --}}
                        @foreach ([
                            'entries.create' => ['Upload', ['entries.create']],
                            'entries.index' => ['History', ['entries.index', 'entries.show', 'entries.review', 'entries.done']],
                            'profiles.index' => ['Profiles', ['profiles.*']],
                            ...(auth()->user()->can('admin') ? ['claude.connect' => ['Connect Claude', ['claude.*']]] : []),
                        ] as $route => [$label, $activeOn])
                            @php $active = request()->routeIs(...$activeOn); @endphp
                            <a href="{{ route($route) }}" @class([
                                'rounded-lg px-3 py-2 font-medium transition',
                                'bg-slate-100 text-slate-900' => $active,
                                'text-slate-600 hover:text-slate-900' => ! $active,
                            ]) @if ($active) aria-current="page" @endif>{{ $label }}</a>
                        @endforeach
                    </nav>
                    <span class="hidden text-slate-600 sm:inline">{{ auth()->user()->name }}</span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn-secondary px-3.5 py-2">Sign out</button>
                    </form>
                </div>
            @endauth
        </div>
    </header>

    <main class="mx-auto max-w-6xl px-4 py-8 sm:px-6 sm:py-12">
        {{ $slot }}
    </main>
</body>
</html>
