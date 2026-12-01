<x-layouts.app :title="$profile->fullName()">
    <div class="mx-auto max-w-3xl">
        <a href="{{ route('profiles.index') }}" class="text-sm font-medium text-slate-500 hover:text-slate-800">← All profiles</a>

        <div class="mt-4 flex flex-col gap-4 sm:flex-row sm:items-center">
            <span @class([
                'grid h-16 w-16 shrink-0 place-items-center rounded-2xl text-xl font-semibold',
                'bg-sky-50 text-sky-700' => $profile->gender === 'Male',
                'bg-rose-50 text-rose-700' => $profile->gender === 'Female',
                'bg-slate-100 text-slate-600' => ! in_array($profile->gender, ['Male', 'Female']),
            ])>
                {{ Str::upper(Str::substr($profile->first_name, 0, 1) . Str::substr($profile->last_name ?? '', 0, 1)) }}
            </span>
            <div class="min-w-0 flex-1">
                <h1 class="text-2xl font-semibold tracking-tight">{{ $profile->fullName() }}</h1>
                <p class="mt-1 text-sm text-slate-600">
                    Profile #{{ $profile->id }}@if ($profile->matri_id) · <span class="font-medium text-slate-800">{{ $profile->matri_id }}</span>@endif
                    · saved {{ $profile->created_at->format('d M Y') }}
                    @if ($profile->creator) by {{ $profile->creator->name }} @endif
                </p>
            </div>
            @if ($profile->entry?->file_path)
                <a href="{{ route('entries.file', $profile->entry) }}" target="_blank" rel="noopener" class="btn-secondary shrink-0">View original biodata</a>
            @endif
        </div>

        @if (session('status'))
            <div class="mt-6 rounded-xl border border-slate-200 bg-white p-4 text-sm text-slate-700" role="status">{{ session('status') }}</div>
        @endif

        <div class="mt-6">@include('profiles.partials.matrimonial-status')</div>

        <div class="mt-8 space-y-6">
            @foreach ($sections as $section)
                @php $filled = collect($section['fields'])->keys()->filter(fn ($name) => filled($values[$name] ?? null)); @endphp
                @continue($filled->isEmpty())

                <section class="card p-5 sm:p-6">
                    <h2 class="text-base font-semibold">{{ $section['title'] }}</h2>
                    <dl class="mt-4 grid gap-x-6 gap-y-4 sm:grid-cols-2">
                        @foreach ($filled as $name)
                            @php $field = $section['fields'][$name]; @endphp
                            <div @class(['sm:col-span-2' => $field['wide'] ?? false])>
                                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">{{ $field['label'] }}</dt>
                                <dd class="mt-1 whitespace-pre-line text-sm text-slate-900">{{ $values[$name] }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </section>
            @endforeach
        </div>
    </div>
</x-layouts.app>
