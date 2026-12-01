<x-layouts.app title="Profiles">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">Profiles</h1>
            <p class="mt-1 text-sm text-slate-600">
                {{ $isAdmin ? 'Every profile saved by your team.' : 'Profiles you have saved.' }}
                <span class="text-slate-400">· {{ number_format($profiles->total()) }} {{ Str::plural('profile', $profiles->total()) }}</span>
            </p>
        </div>
        @if ($profiles->total())
            <div class="flex gap-2">
                <a href="{{ route('profiles.export', request()->query() + ['format' => 'csv']) }}" class="btn-secondary">Download CSV</a>
                <a href="{{ route('profiles.export', request()->query() + ['format' => 'json']) }}" class="btn-secondary">JSON</a>
            </div>
        @endif
    </div>

    <form method="GET" class="mt-6 flex flex-col gap-3 sm:flex-row">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Search name, mobile or city" class="input sm:max-w-xs" aria-label="Search profiles">
        <select name="gender" class="input sm:w-36" aria-label="Gender" onchange="this.form.submit()">
            <option value="">Any gender</option>
            @foreach ($options['gender'] ?? [] as $o)
                <option value="{{ $o['value'] }}" @selected(request('gender') === $o['value'])>{{ $o['label'] }}</option>
            @endforeach
        </select>
        <select name="religion" class="input sm:w-44" aria-label="Religion" onchange="this.form.submit()">
            <option value="">Any religion</option>
            @foreach ($options['religion'] ?? [] as $o)
                <option value="{{ $o['value'] }}" @selected(request('religion') === $o['value'])>{{ $o['label'] }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn-secondary">Search</button>
    </form>

    @if ($profiles->isEmpty())
        <div class="card mt-6 px-6 py-16 text-center">
            <p class="font-medium">{{ request()->hasAny(['q', 'gender', 'religion']) ? 'No profiles match your search.' : 'No profiles yet.' }}</p>
            <p class="mt-1 text-sm text-slate-500">Profiles appear here after you review and save a biodata.</p>
            @unless (request()->hasAny(['q', 'gender', 'religion']))
                <a href="{{ route('entries.create') }}" class="btn-primary mt-6">Upload a biodata</a>
            @endunless
        </div>
    @else
        <div class="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($profiles as $profile)
                <a href="{{ route('profiles.show', $profile) }}" class="card group flex gap-4 p-4 transition hover:border-brand-500 hover:shadow-md">
                    <span @class([
                        'grid h-11 w-11 shrink-0 place-items-center rounded-full text-sm font-semibold',
                        'bg-sky-50 text-sky-700' => $profile->gender === 'Male',
                        'bg-rose-50 text-rose-700' => $profile->gender === 'Female',
                        'bg-slate-100 text-slate-600' => ! in_array($profile->gender, ['Male', 'Female']),
                    ])>
                        {{ Str::upper(Str::substr($profile->first_name, 0, 1) . Str::substr($profile->last_name ?? '', 0, 1)) }}
                    </span>
                    <div class="min-w-0">
                        <p class="truncate font-medium text-slate-900 group-hover:text-brand-600">{{ $profile->fullName() }}</p>
                        <p class="truncate text-sm text-slate-500">
                            {{ collect([$profile->dob ? $profile->dob->age . ' yrs' : null, $profile->religion, $profile->caste])->filter()->implode(' · ') ?: '—' }}
                        </p>
                        <p class="truncate text-sm text-slate-500">
                            {{ collect([$profile->education, $profile->city ?: $profile->district])->filter()->implode(' · ') }}
                        </p>
                    </div>
                </a>
            @endforeach
        </div>

        <div class="mt-6">{{ $profiles->links() }}</div>
    @endif
</x-layouts.app>
