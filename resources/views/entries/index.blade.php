<x-layouts.app title="History">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">History</h1>
            <p class="mt-1 text-sm text-slate-600">{{ $isAdmin ? 'All uploads by every user.' : 'Biodatas you have uploaded.' }}</p>
        </div>
        <a href="{{ route('entries.create') }}" class="btn-primary">Upload biodata</a>
    </div>

    @if (session('status'))
        <div class="mt-6 rounded-xl border border-slate-200 bg-white p-4 text-sm text-slate-700" role="status">{{ session('status') }}</div>
    @endif

    @if ($today)
        <dl class="card mt-6 grid grid-cols-2 divide-slate-100 text-sm sm:grid-cols-4 sm:divide-x">
            @foreach ([
                ['Uploads today', number_format($today->uploads) . (config('agent.limits.daily_total') ? ' / ' . config('agent.limits.daily_total') : ''), ($today->reused ?? 0) . ' reused for free'],
                ['Tokens today', number_format($today->input + $today->output), number_format($today->input) . ' in · ' . number_format($today->output) . ' out'],
                ['AI cost today', '$' . number_format($today->cost, 2), '≈ ₹' . number_format($today->cost * config('agent.usd_to_inr'), 2)],
                ['AI cost this month', '$' . number_format($monthCost, 2), '≈ ₹' . number_format($monthCost * config('agent.usd_to_inr'), 2)],
            ] as [$label, $value, $note])
                <div class="px-5 py-4">
                    <dt class="text-slate-500">{{ $label }}</dt>
                    <dd class="mt-1 text-lg font-semibold tabular-nums">{{ $value }}</dd>
                    <dd class="text-xs text-slate-500 tabular-nums">{{ $note }}</dd>
                </div>
            @endforeach
        </dl>
    @endif

    <form method="GET" class="mt-6 flex flex-col gap-3 sm:flex-row">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Search by file name" class="input sm:max-w-xs" aria-label="Search by file name">
        <select name="status" class="input sm:w-48" aria-label="Filter by status" onchange="this.form.submit()">
            <option value="">All statuses</option>
            @foreach (App\Models\DataEntryJob::STATUS_LABELS as $value => [$label])
                <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn-secondary">Search</button>
    </form>

    @if ($jobs->isEmpty())
        <div class="card mt-6 px-6 py-16 text-center">
            <p class="font-medium">{{ request()->hasAny(['q', 'status']) ? 'No uploads match your search.' : 'No uploads yet.' }}</p>
            <p class="mt-1 text-sm text-slate-500">Uploaded biodatas will appear here.</p>
        </div>
    @else
        <div class="card mt-6 overflow-hidden">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50 text-xs font-medium uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3">File</th>
                        <th class="hidden px-5 py-3 md:table-cell">Profile</th>
                        @if ($isAdmin)<th class="hidden px-5 py-3 lg:table-cell">Uploaded by</th>@endif
                        <th class="px-5 py-3">Status</th>
                        @if ($isAdmin)<th class="hidden px-5 py-3 text-right xl:table-cell">AI cost</th>@endif
                        <th class="hidden px-5 py-3 sm:table-cell">Date</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($jobs as $job)
                        @php [$label, $color] = App\Models\DataEntryJob::STATUS_LABELS[$job->status]; @endphp
                        <tr class="transition hover:bg-slate-50">
                            <td class="max-w-0 px-5 py-4">
                                <a href="{{ route('entries.show', $job) }}" class="block truncate font-medium text-slate-900 hover:text-brand-600">
                                    {{ $job->original_name }}
                                </a>
                                @if ($job->source === App\Models\DataEntryJob::SOURCE_CLAUDE)
                                    <span class="mt-1 inline-flex rounded-full bg-orange-50 px-2 py-0.5 text-xs font-medium text-orange-700">via Claude</span>
                                @endif
                            </td>
                            <td class="hidden px-5 py-4 text-slate-600 md:table-cell">{{ $job->children_count ? $job->children_count . ' people' : ($job->profile?->fullName() ?? '—') }}</td>
                            @if ($isAdmin)<td class="hidden px-5 py-4 text-slate-600 lg:table-cell">{{ $job->user?->name ?? '—' }}</td>@endif
                            <td class="px-5 py-4">
                                <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium {{ $color }}">{{ $label }}</span>
                            </td>
                            @if ($isAdmin)
                                <td class="hidden whitespace-nowrap px-5 py-4 text-right tabular-nums text-slate-600 xl:table-cell">
                                    @if ($job->reused)
                                        <span title="Same file was read before">Reused</span>
                                    @elseif ($job->input_tokens !== null)
                                        <span title="{{ number_format($job->input_tokens) }} in · {{ number_format($job->output_tokens) }} out tokens · {{ $job->model }}">
                                            {{ App\Models\DataEntryJob::formatCost($job->cost_usd !== null ? (float) $job->cost_usd : null) }}
                                        </span>
                                    @else
                                        —
                                    @endif
                                </td>
                            @endif
                            <td class="hidden whitespace-nowrap px-5 py-4 text-slate-500 sm:table-cell" title="{{ $job->created_at->format('d M Y, h:i A') }}">
                                {{ $job->created_at->diffForHumans() }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-6">{{ $jobs->links() }}</div>
    @endif
</x-layouts.app>
