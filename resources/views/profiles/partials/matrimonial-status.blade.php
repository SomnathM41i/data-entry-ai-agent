{{-- Whether this profile is also a member on the matrimonial website --}}
@php $registerOn = app(App\Services\MatrimonialRegister::class)->enabled(); @endphp

@if ($profile->matri_id && ! $profile->matched_existing)
    <div class="rounded-xl border border-green-200 bg-green-50 p-4 text-left text-sm text-green-900" role="status">
        <p class="font-medium">Added to the matrimonial website as {{ $profile->matri_id }}</p>
        <p class="mt-1 text-green-800">It shows on the site after an admin approves it in the site's admin panel.</p>
    </div>
@elseif ($profile->matri_id)
    <div class="rounded-xl border border-sky-200 bg-sky-50 p-4 text-left text-sm text-sky-900" role="status">
        <p class="font-medium">Already a member: {{ $profile->matri_id }}</p>
        <p class="mt-1 text-sky-800">Someone with the same mobile or email is registered on the matrimonial website, so they were not added again.</p>
    </div>
@elseif ($registerOn)
    <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-left text-sm text-amber-900" role="alert">
        <p class="font-medium">Not on the matrimonial website yet</p>
        @if ($profile->sync_error)
            <p class="mt-1 text-amber-800">{{ $profile->sync_error }}</p>
        @endif
        <form method="POST" action="{{ route('profiles.sync', $profile) }}" class="mt-3">
            @csrf
            <button type="submit" class="btn-secondary">{{ $profile->sync_error ? 'Try again' : 'Add to website' }}</button>
        </form>
    </div>
@endif
