@php
    $states = collect($sections)->flatMap(fn ($s) => array_keys($s['fields']))
        ->map(fn ($name) => $mapped[$name]['status'] ?? 'missing')
        ->countBy();
    $isImage = str_starts_with($job->mime_type, 'image/');
    $isPdf = $job->mime_type === 'application/pdf';
@endphp

<x-layouts.app title="Review profile">
    <form method="POST" action="{{ route('entries.confirm', $job) }}" data-review-form>
        @csrf

        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight sm:text-3xl">Review profile</h1>
                <p class="mt-1.5 text-sm text-slate-600">
                    Check the details the AI filled in from <span class="font-medium text-slate-800">{{ $job->original_name }}</span>@if ($job->person_label) <span class="text-slate-500">({{ $job->person_label }})</span>@endif.
                </p>
            </div>
            <div class="flex flex-wrap gap-2 text-xs font-medium">
                <span class="rounded-full bg-green-50 px-3 py-1 text-green-700">{{ $states['matched'] ?? 0 }} filled</span>
                @if ($states['unsure'] ?? 0)
                    <span class="rounded-full bg-amber-50 px-3 py-1 text-amber-700">{{ $states['unsure'] }} to check</span>
                @endif
                <span class="rounded-full bg-slate-100 px-3 py-1 text-slate-600">{{ $states['missing'] ?? 0 }} not found</span>
            </div>
        </div>

        @if ($errors->any())
            <div class="mt-6 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">
                Some details need fixing. They're marked in red below.
            </div>
        @endif

        @if ($duplicates->isNotEmpty())
            @php $strong = $duplicates->contains('strong', true); @endphp
            <section @class([
                'mt-6 rounded-2xl border p-5',
                'border-red-200 bg-red-50/70' => $strong,
                'border-amber-200 bg-amber-50/70' => ! $strong,
            ]) role="alert">
                <h2 @class(['font-semibold', 'text-red-900' => $strong, 'text-amber-900' => ! $strong])>
                    {{ $strong ? 'This person may already have a profile' : 'A similar profile already exists' }}
                </h2>
                <p class="mt-1 text-sm text-slate-700">
                    @if (session('duplicate_check'))
                        Nothing was saved yet. Check the {{ Str::plural('profile', $duplicates->count()) }} below, then choose what to do.
                    @else
                        Check before saving, so the same person isn't added twice.
                    @endif
                </p>

                <ul class="mt-4 space-y-2">
                    @foreach ($duplicates as $match)
                        @php $p = $match['profile']; @endphp
                        <li class="flex flex-col gap-2 rounded-xl bg-white p-3 ring-1 ring-slate-200 sm:flex-row sm:items-center">
                            <div class="min-w-0 flex-1">
                                @if ($p->canBeViewedBy(auth()->user()))
                                    <a href="{{ route('profiles.show', $p) }}" target="_blank" rel="noopener" class="font-medium text-slate-900 hover:text-brand-600">
                                        {{ $p->fullName() }} <span class="text-slate-400">#{{ $p->id }}</span>
                                    </a>
                                @else
                                    <p class="font-medium text-slate-900">{{ $p->fullName() }} <span class="text-slate-400">#{{ $p->id }}, saved by another user</span></p>
                                @endif
                                <p class="text-sm text-slate-500">
                                    {{ collect([$p->dob?->format('d M Y'), $p->city ?: $p->district, $p->education])->filter()->implode(' · ') }}
                                </p>
                            </div>
                            <div class="flex flex-wrap gap-1.5">
                                @foreach ($match['reasons'] as $reason)
                                    <span @class([
                                        'rounded-full px-2 py-0.5 text-xs font-medium',
                                        'bg-red-100 text-red-700' => $match['strong'],
                                        'bg-amber-100 text-amber-800' => ! $match['strong'],
                                    ])>{{ $reason }}</span>
                                @endforeach
                            </div>
                        </li>
                    @endforeach
                </ul>

                <div class="mt-4 flex flex-col gap-2 sm:flex-row">
                    <button type="submit" form="discard-form" class="btn-secondary">It's the same person, don't save</button>
                    <button type="submit" name="save_anyway" value="1" class="btn-primary">Different person, save anyway</button>
                </div>
            </section>
        @endif

        <button type="button" class="btn-secondary mt-6 w-full lg:hidden" data-preview-toggle aria-expanded="false">
            Show original biodata
        </button>

        <div class="mt-6 grid gap-6 lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)] lg:items-start">
            {{-- Original biodata --}}
            <aside class="card hidden overflow-hidden lg:sticky lg:top-6 lg:block" data-preview>
                @if ($job->source === App\Models\DataEntryJob::SOURCE_CLAUDE)
                    <div class="grid h-64 place-items-center p-6 text-center">
                        <div>
                            <span class="inline-flex rounded-full bg-orange-50 px-2.5 py-1 text-xs font-medium text-orange-700">Sent from Claude chat</span>
                            <p class="mt-3 text-sm text-slate-600">The original biodata is in your Claude conversation. Open it there to compare.</p>
                        </div>
                    </div>
                @else
                <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3">
                    <p class="text-sm font-medium">Original biodata</p>
                    <a href="{{ route('entries.file', $job) }}" target="_blank" rel="noopener" class="text-sm font-medium text-brand-600 hover:text-brand-700">
                        Open full size
                    </a>
                </div>
                <div class="h-[70vh] bg-slate-100 lg:h-[calc(100vh-10rem)]">
                    @if ($isImage)
                        <img src="{{ route('entries.file', $job) }}" alt="Uploaded biodata" class="h-full w-full object-contain">
                    @elseif ($isPdf)
                        <iframe src="{{ route('entries.file', $job) }}" title="Uploaded biodata" class="h-full w-full"></iframe>
                    @else
                        <div class="grid h-full place-items-center p-6 text-center text-sm text-slate-500">
                            This file type can't be previewed here. Use “Open full size” to open it.
                        </div>
                    @endif
                </div>
                @endif
            </aside>

            {{-- Extracted details --}}
            <div class="space-y-6">
                @foreach ($sections as $section)
                    <section class="card p-5 sm:p-6">
                        <h2 class="text-base font-semibold">{{ $section['title'] }}</h2>
                        <div class="mt-4 grid gap-4 sm:grid-cols-2">
                            @foreach ($section['fields'] as $name => $field)
                                <x-review-field :name="$name" :field="$field" :options="$options" :mapped="$mapped" />
                            @endforeach
                        </div>
                    </section>
                @endforeach

                <div class="card sticky bottom-4 flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-sm text-slate-600">Nothing is saved until you press Save.</p>
                    <button type="submit" class="btn-primary px-6 py-3">Save profile</button>
                </div>
            </div>
        </div>
    </form>

    @if ($duplicates->isNotEmpty())
        <form id="discard-form" method="POST" action="{{ route('entries.discard', $job) }}" class="hidden">
            @csrf
            <input type="hidden" name="profile_id" value="{{ $duplicates->first()['profile']->id }}">
        </form>
    @endif
</x-layouts.app>
