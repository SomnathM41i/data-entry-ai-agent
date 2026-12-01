@php
    $passed = collect($checks)->where('ok', true)->count();
    $step = fn (string $action, string $hint) => compact('action', 'hint');
@endphp

<x-layouts.app title="Deployment">
    <div class="mx-auto max-w-3xl">
        <div class="flex items-start justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">Deployment</h1>
                <p class="mt-1 text-sm text-slate-600">Set up the app on this server. Run the steps in order.</p>
            </div>
            <form method="POST" action="{{ route('deploy.lock') }}">
                @csrf
                <button type="submit" class="btn-secondary">Lock</button>
            </form>
        </div>

        @if ($result = session('result'))
            <div @class([
                'mt-6 rounded-xl border p-4 text-sm',
                'border-green-200 bg-green-50 text-green-900' => $result['ok'],
                'border-red-200 bg-red-50 text-red-900' => ! $result['ok'],
            ]) role="status">
                <p class="font-medium">{{ $result['title'] }}: {{ $result['ok'] ? 'done' : 'failed' }}</p>
                <pre class="mt-2 max-h-64 overflow-auto whitespace-pre-wrap font-mono text-xs opacity-80">{{ $result['output'] }}</pre>
            </div>
        @endif

        {{-- Server checks --}}
        <section class="card mt-6">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <h2 class="font-semibold">Server checks</h2>
                <span @class([
                    'rounded-full px-2.5 py-1 text-xs font-medium',
                    'bg-green-50 text-green-700' => $passed === count($checks),
                    'bg-amber-50 text-amber-700' => $passed !== count($checks),
                ])>{{ $passed }} / {{ count($checks) }} passed</span>
            </div>
            <ul class="divide-y divide-slate-100">
                @foreach ($checks as $check)
                    <li class="flex items-center gap-3 px-5 py-3 text-sm">
                        @if ($check['ok'])
                            <svg class="h-5 w-5 shrink-0 text-matched" viewBox="0 0 20 20" fill="currentColor" aria-label="Passed"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.7-9.3a1 1 0 00-1.4-1.4L9 10.6 7.7 9.3a1 1 0 00-1.4 1.4l2 2a1 1 0 001.4 0l4-4z" clip-rule="evenodd"/></svg>
                        @else
                            <svg class="h-5 w-5 shrink-0 text-missing" viewBox="0 0 20 20" fill="currentColor" aria-label="Failed"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.7 7.3a1 1 0 00-1.4 1.4L8.6 10l-1.3 1.3a1 1 0 101.4 1.4l1.3-1.3 1.3 1.3a1 1 0 001.4-1.4L11.4 10l1.3-1.3a1 1 0 00-1.4-1.4L10 8.6 8.7 7.3z" clip-rule="evenodd"/></svg>
                        @endif
                        <span class="flex-1 font-medium">{{ $check['label'] }}</span>
                        <span class="text-right text-slate-500">{{ $check['detail'] }}</span>
                    </li>
                @endforeach
            </ul>
        </section>

        {{-- Setup steps --}}
        <section class="card mt-6">
            <h2 class="border-b border-slate-100 px-5 py-4 font-semibold">Setup</h2>
            <ol class="divide-y divide-slate-100">
                @foreach ([
                    $step('migrate', 'Safe to run again after every update.'),
                    $step('lists', 'Religion, caste, education, state and district lists, exactly as the matrimonial website has them. Run again whenever that site changes its lists.'),
                ] as $i => $item)
                    <li class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center">
                        <span class="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-brand-50 text-xs font-semibold text-brand-700">{{ $i + 1 }}</span>
                        <div class="flex-1">
                            <p class="text-sm font-medium">{{ $actions[$item['action']] }}</p>
                            <p class="text-sm text-slate-500">{{ $item['hint'] }}</p>
                        </div>
                        <form method="POST" action="{{ route('deploy.run', $item['action']) }}" data-busy-form>
                            @csrf
                            <button type="submit" class="btn-primary w-full sm:w-auto">Run</button>
                        </form>
                    </li>
                @endforeach

                <li class="px-5 py-4">
                    <div class="flex items-center gap-3">
                        <span class="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-brand-50 text-xs font-semibold text-brand-700">3</span>
                        <p class="text-sm font-medium">Create admin account</p>
                        @if ($hasAdmin)
                            <span class="ml-auto rounded-full bg-green-50 px-2.5 py-1 text-xs font-medium text-green-700">Admin exists</span>
                        @endif
                    </div>

                    @unless ($hasAdmin)
                        <form method="POST" action="{{ route('deploy.admin') }}" class="mt-4 grid gap-4 sm:ml-10 sm:grid-cols-2">
                            @csrf
                            <div>
                                <label for="name" class="label">Name</label>
                                <input id="name" name="name" value="{{ old('name') }}" class="input" required>
                                @error('name')<p class="mt-1.5 text-sm text-missing">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="email" class="label">Email</label>
                                <input id="email" name="email" type="email" value="{{ old('email') }}" class="input" required>
                                @error('email')<p class="mt-1.5 text-sm text-missing">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="password" class="label">Password</label>
                                <input id="password" name="password" type="password" class="input" autocomplete="new-password" required>
                                @error('password')<p class="mt-1.5 text-sm text-missing">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="password_confirmation" class="label">Confirm password</label>
                                <input id="password_confirmation" name="password_confirmation" type="password" class="input" autocomplete="new-password" required>
                            </div>
                            <div class="sm:col-span-2">
                                <button type="submit" class="btn-primary">Create admin</button>
                            </div>
                        </form>
                    @endunless
                </li>

                <li class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center">
                    <span class="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-brand-50 text-xs font-semibold text-brand-700">4</span>
                    <div class="flex-1">
                        <p class="text-sm font-medium">{{ $actions['optimize'] }}</p>
                        <p class="text-sm text-slate-500">Run last, and again after changing .env.</p>
                    </div>
                    <form method="POST" action="{{ route('deploy.run', 'optimize') }}" data-busy-form>
                        @csrf
                        <button type="submit" class="btn-primary w-full sm:w-auto">Run</button>
                    </form>
                </li>
            </ol>
        </section>

        {{-- Maintenance --}}
        <section class="card mt-6">
            <h2 class="border-b border-slate-100 px-5 py-4 font-semibold">Maintenance</h2>
            <div class="divide-y divide-slate-100">
                @foreach (['clear' => 'Use if a change to .env is not picked up.', 'queue' => 'Runs the background worker once. Useful while the cron job is not set up yet.', 'seed' => 'Built-in starter lists. Only if the matrimonial website is not connected.'] as $action => $hint)
                    <div class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center">
                        <div class="flex-1">
                            <p class="text-sm font-medium">{{ $actions[$action] }}</p>
                            <p class="text-sm text-slate-500">{{ $hint }}</p>
                        </div>
                        <form method="POST" action="{{ route('deploy.run', $action) }}" data-busy-form>
                            @csrf
                            <button type="submit" class="btn-secondary w-full sm:w-auto">Run</button>
                        </form>
                    </div>
                @endforeach
            </div>
        </section>

        <p class="mt-6 rounded-xl bg-amber-50 p-4 text-sm text-amber-800">
            When setup is finished, delete <code class="font-mono">DEPLOY_KEY</code> from <code class="font-mono">.env</code>,
            then click <span class="font-medium">Run</span> on step 4 once more. This page then switches itself off.
        </p>
    </div>
</x-layouts.app>
