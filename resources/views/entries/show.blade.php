@php
    $steps = [
        ['key' => 'uploaded', 'title' => 'Biodata uploaded', 'text' => 'Stored privately.'],
        ['key' => 'processing', 'title' => 'Reading the biodata', 'text' => 'The AI is pulling out names, dates, education and family details.'],
        ['key' => 'matching', 'title' => 'Matching details', 'text' => 'Checking each value against our lists.'],
        ['key' => 'extracted', 'title' => 'Ready for review', 'text' => 'Check the details and save the profile.'],
    ];
@endphp

<x-layouts.app title="Processing">
    <div class="mx-auto max-w-xl" data-job-progress
         data-status-url="{{ route('entries.status', $job) }}"
         data-status="{{ $job->status }}">

        <div class="text-center">
            <h1 class="text-2xl font-semibold tracking-tight sm:text-3xl" data-heading>
                {{ $job->isDone() ? 'Finished' : 'Working on your biodata' }}
            </h1>
            <p class="mt-2 text-sm text-slate-600">Usually takes 10–30 seconds. You can stay on this page.</p>
        </div>

        <div class="card mt-8 p-6 sm:p-8">
            <div class="flex items-center gap-3 border-b border-slate-100 pb-5">
                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-brand-50 text-brand-600">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6M7 4h7l5 5v11a1 1 0 01-1 1H7a1 1 0 01-1-1V5a1 1 0 011-1z"/>
                    </svg>
                </span>
                <div class="min-w-0">
                    <p class="truncate font-medium">{{ $job->original_name }}</p>
                    <p class="text-sm text-slate-500">Uploaded {{ $job->created_at->diffForHumans() }}</p>
                </div>
            </div>

            <ol class="mt-6 space-y-1" aria-live="polite">
                @foreach ($steps as $i => $step)
                    <li class="relative flex gap-4 pb-6 last:pb-0" data-step="{{ $step['key'] }}">
                        @unless ($loop->last)
                            <span class="absolute top-8 left-[15px] h-[calc(100%-2rem)] w-px bg-slate-200" data-line></span>
                        @endunless

                        <span class="relative grid h-8 w-8 shrink-0 place-items-center rounded-full border-2 border-slate-200 bg-white text-xs font-semibold text-slate-400" data-icon>
                            <span data-num>{{ $i + 1 }}</span>
                            <svg class="hidden h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true" data-check>
                                <path fill-rule="evenodd" d="M16.7 5.3a1 1 0 010 1.4l-8 8a1 1 0 01-1.4 0l-4-4a1 1 0 011.4-1.4L8 12.6l7.3-7.3a1 1 0 011.4 0z" clip-rule="evenodd"/>
                            </svg>
                            <svg class="hidden h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true" data-spin>
                                <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="3" class="opacity-25"/>
                                <path d="M21 12a9 9 0 00-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round"/>
                            </svg>
                        </span>
                        <div class="pt-1">
                            <p class="text-sm font-medium text-slate-400" data-title>{{ $step['title'] }}</p>
                            <p class="mt-0.5 text-sm text-slate-400" data-text>{{ $step['text'] }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>

            <div class="mt-6 hidden rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert" data-error>
                <p class="font-medium">We couldn't read this biodata.</p>
                <p class="mt-1" data-error-text></p>
                <a href="{{ route('entries.create') }}" class="btn-secondary mt-4">Try another file</a>
            </div>
        </div>
    </div>
</x-layouts.app>
