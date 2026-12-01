<x-layouts.app title="Profile saved">
    <div class="mx-auto max-w-md text-center">
        <span class="mx-auto grid h-14 w-14 place-items-center rounded-full bg-green-50 text-matched">
            <svg class="h-7 w-7" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M16.7 5.3a1 1 0 010 1.4l-8 8a1 1 0 01-1.4 0l-4-4a1 1 0 011.4-1.4L8 12.6l7.3-7.3a1 1 0 011.4 0z" clip-rule="evenodd"/></svg>
        </span>
        <h1 class="mt-5 text-2xl font-semibold tracking-tight">Profile saved</h1>
        <p class="mt-2 text-slate-600">{{ $profile->fullName() }}'s profile has been created.</p>

        <dl class="card mt-8 divide-y divide-slate-100 text-left text-sm">
            @foreach ([
                'Profile ID' => '#' . $profile->id,
                'Gender' => $profile->gender,
                'Date of birth' => $profile->dob?->format('d M Y'),
                'Education' => $profile->education,
                'Location' => collect([$profile->city, $profile->district])->filter()->implode(', '),
            ] as $label => $value)
                @if (filled($value))
                    <div class="flex justify-between gap-4 px-5 py-3">
                        <dt class="text-slate-500">{{ $label }}</dt>
                        <dd class="text-right font-medium">{{ $value }}</dd>
                    </div>
                @endif
            @endforeach
        </dl>

        <div class="mt-4">@include('profiles.partials.matrimonial-status')</div>

        @if ($job->parent_id)
            <a href="{{ route('entries.show', $job->parent_id) }}" class="btn-primary mt-8 w-full py-3">Back to the other people in this file</a>
            <a href="{{ route('entries.create') }}" class="btn-secondary mt-3 w-full py-3">Upload another file</a>
        @else
            <a href="{{ route('entries.create') }}" class="btn-primary mt-8 w-full py-3">Upload another biodata</a>
        @endif
    </div>
</x-layouts.app>
