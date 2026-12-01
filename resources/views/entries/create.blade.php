<x-layouts.app title="Upload biodata">
    <div class="mx-auto max-w-2xl">
        <div class="text-center">
            <span class="inline-flex items-center gap-1.5 rounded-full bg-brand-50 px-3 py-1 text-xs font-medium text-brand-700">
                <span class="h-1.5 w-1.5 rounded-full bg-brand-500"></span>
                AI-powered profile entry
            </span>
            <h1 class="mt-4 text-3xl font-semibold tracking-tight sm:text-4xl">Upload a biodata</h1>
            <p class="mx-auto mt-3 max-w-md text-slate-600">
                The agent reads it, fills in the profile, and you check everything before it's saved.
            </p>
        </div>

        @if (session('uploaded'))
            <div class="mt-8 flex items-start gap-3 rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-800" role="status">
                <svg class="mt-0.5 h-5 w-5 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.7-9.3a1 1 0 00-1.4-1.4L9 10.6 7.7 9.3a1 1 0 00-1.4 1.4l2 2a1 1 0 001.4 0l4-4z" clip-rule="evenodd"/></svg>
                <p><span class="font-medium">{{ session('uploaded') }}</span> uploaded successfully.</p>
            </div>
        @endif

        <form method="POST" action="{{ route('entries.store') }}" enctype="multipart/form-data"
              class="card mt-8 p-6 sm:p-8" data-upload-form>
            @csrf

            <label for="biodata" data-dropzone
                   class="group relative flex cursor-pointer flex-col items-center justify-center rounded-2xl border-2 border-dashed border-slate-300 bg-slate-50/60 px-6 py-12 text-center transition hover:border-brand-500 hover:bg-brand-50/40">
                <input id="biodata" name="biodata" type="file" class="sr-only"
                       accept=".pdf,.docx,.jpg,.jpeg,.png,.webp" required data-file-input>

                <div data-empty-state>
                    <span class="mx-auto grid h-14 w-14 place-items-center rounded-2xl bg-white shadow-sm ring-1 ring-slate-200 transition group-hover:ring-brand-200">
                        <svg class="h-7 w-7 text-brand-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 16V4m0 0l-4 4m4-4l4 4M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2"/>
                        </svg>
                    </span>
                    <p class="mt-4 text-base font-medium">
                        <span class="text-brand-600">Choose a file</span> or drag it here
                    </p>
                    <p class="mt-1 text-sm text-slate-500">
                        PDF, Word (.docx) or photo · up to {{ config('agent.upload.max_mb') }} MB
                    </p>
                </div>

                <div class="hidden w-full items-center gap-4 text-left" data-selected-state>
                    <span class="grid h-12 w-12 shrink-0 place-items-center rounded-xl bg-brand-50 text-brand-600">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6M7 4h7l5 5v11a1 1 0 01-1 1H7a1 1 0 01-1-1V5a1 1 0 011-1z"/>
                        </svg>
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-medium" data-file-name></p>
                        <p class="text-sm text-slate-500" data-file-size></p>
                    </div>
                    <span class="text-sm font-medium text-brand-600">Change</span>
                </div>
            </label>

            @error('biodata')
                <p class="mt-3 text-sm text-missing">{{ $message }}</p>
            @enderror

            <label class="mt-6 flex items-start gap-3 text-sm text-slate-600">
                <input type="checkbox" name="consent" value="1" required @checked(old('consent'))
                       class="mt-0.5 h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500" data-consent>
                <span>
                    I allow the AI to read this biodata to fill in the profile. The file is stored privately
                    and deleted after {{ config('agent.retention_days') }} days.
                </span>
            </label>
            @error('consent')
                <p class="mt-2 text-sm text-missing">{{ $message }}</p>
            @enderror

            <button type="submit" class="btn-primary mt-6 w-full py-3 text-base" disabled data-submit>
                <span data-submit-label>Read biodata</span>
                <svg class="hidden h-5 w-5 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true" data-spinner>
                    <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" class="opacity-25"/>
                    <path d="M22 12a10 10 0 00-10-10" stroke="currentColor" stroke-width="3" stroke-linecap="round"/>
                </svg>
            </button>
        </form>

        <ol class="mt-10 grid gap-4 text-sm sm:grid-cols-3">
            @foreach ([
                ['Upload', 'PDF, Word file or a photo of the biodata.'],
                ['AI fills the profile', 'Details are read and matched to our lists.'],
                ['You review', 'Fix anything, then save the profile.'],
            ] as $i => [$step, $text])
                <li class="flex gap-3">
                    <span class="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-white text-xs font-semibold text-brand-700 ring-1 ring-slate-200">{{ $i + 1 }}</span>
                    <div>
                        <p class="font-medium text-slate-900">{{ $step }}</p>
                        <p class="mt-0.5 text-slate-500">{{ $text }}</p>
                    </div>
                </li>
            @endforeach
        </ol>
    </div>
</x-layouts.app>
