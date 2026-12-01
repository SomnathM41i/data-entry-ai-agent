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

        <button type="button" class="btn-secondary mt-6 w-full lg:hidden" data-preview-toggle aria-expanded="false">
            Show original biodata
        </button>

        <div class="mt-6 grid gap-6 lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)] lg:items-start">
            {{-- Original biodata --}}
            <aside class="card hidden overflow-hidden lg:sticky lg:top-6 lg:block" data-preview>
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
                            Word files can't be previewed here. Use “Open full size” to download it.
                        </div>
                    @endif
                </div>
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
</x-layouts.app>
