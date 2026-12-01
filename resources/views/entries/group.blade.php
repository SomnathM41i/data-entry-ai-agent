@php
    $saved = $people->where('status', App\Models\DataEntryJob::CONFIRMED)->count();
@endphp

<x-layouts.app title="Biodatas in this file">
    <div class="mx-auto max-w-2xl">
        <div class="text-center">
            <span class="inline-flex items-center gap-1.5 rounded-full bg-violet-50 px-3 py-1 text-xs font-medium text-violet-700">
                {{ $people->count() }} biodatas found
            </span>
            <h1 class="mt-4 text-2xl font-semibold tracking-tight sm:text-3xl">This file has {{ $people->count() }} people</h1>
            <p class="mt-2 text-sm text-slate-600">
                Each person gets their own profile. Check and save them one by one.
            </p>
        </div>

        @if ($skipped = $job->extracted_data['skipped_for_limit'] ?? 0)
            <div class="mt-6 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900" role="status">
                {{ $skipped }} more {{ Str::plural('biodata', $skipped) }} in this file {{ $skipped === 1 ? 'was' : 'were' }} not read
                because today's upload limit was reached. Upload the same file again tomorrow to read them. That re-read is free.
            </div>
        @endif

        @if ($job->extracted_data['more'] ?? false)
            <div class="mt-6 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900" role="status">
                This file has more than {{ config('agent.limits.max_people_per_file') }} biodatas. Only the first
                {{ config('agent.limits.max_people_per_file') }} were read. Upload the rest as a separate file.
            </div>
        @endif

        <div class="card mt-8 overflow-hidden">
            <div class="flex items-center justify-between gap-4 border-b border-slate-100 px-5 py-4">
                <p class="truncate text-sm font-medium">{{ $job->original_name }}</p>
                <p class="shrink-0 text-sm text-slate-500">{{ $saved }} of {{ $people->count() }} saved</p>
            </div>

            <div class="h-1.5 bg-slate-100" aria-hidden="true">
                <div class="h-full bg-matched transition-all" style="width: {{ $people->count() ? round($saved / $people->count() * 100) : 0 }}%"></div>
            </div>

            <ul class="divide-y divide-slate-100">
                @foreach ($people as $i => $person)
                    @php
                        $name = trim(implode(' ', array_filter([
                            $person->extracted_data['first_name'] ?? null,
                            $person->extracted_data['last_name'] ?? null,
                        ])));
                        [$label, $color] = App\Models\DataEntryJob::STATUS_LABELS[$person->status];
                    @endphp
                    <li class="flex items-center gap-4 px-5 py-4">
                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-violet-50 text-sm font-semibold text-violet-700">
                            {{ $i + 1 }}
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-medium">{{ $name ?: 'Name not found' }}</p>
                            <p class="truncate text-sm text-slate-500">{{ $person->person_label ?? 'Person ' . ($i + 1) }}</p>
                        </div>
                        <span class="hidden rounded-full px-2.5 py-1 text-xs font-medium sm:inline-flex {{ $color }}">{{ $label }}</span>
                        @if ($person->status === App\Models\DataEntryJob::EXTRACTED)
                            <a href="{{ route('entries.review', $person) }}" class="btn-primary shrink-0 px-4 py-2">Review</a>
                        @else
                            <a href="{{ route('entries.show', $person) }}" class="btn-secondary shrink-0 px-4 py-2">View</a>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>

        <div class="mt-8 text-center">
            <a href="{{ route('entries.create') }}" class="text-sm font-medium text-brand-600 hover:text-brand-700">Upload another file</a>
        </div>
    </div>
</x-layouts.app>
