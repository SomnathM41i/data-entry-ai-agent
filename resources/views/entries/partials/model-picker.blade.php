@php
    $inr = config('agent.usd_to_inr');
    $rupees = fn (float $usd) => '₹' . number_format($usd * $inr, $usd * $inr < 1 ? 2 : 1);
    $selected = old('model', config('agent.anthropic.model'));

    // Full class names written out so Tailwind includes them
    $themes = [
        'violet' => [
            'card' => 'has-[:checked]:border-violet-500 has-[:checked]:bg-violet-50/70 has-[:checked]:ring-violet-500',
            'badge' => 'bg-violet-100 text-violet-700',
            'on' => 'bg-violet-500',
            'dot' => 'group-has-[:checked]:border-violet-500 group-has-[:checked]:bg-violet-500',
            'price' => 'text-violet-700',
            'head' => 'text-violet-700',
        ],
        'sky' => [
            'card' => 'has-[:checked]:border-sky-500 has-[:checked]:bg-sky-50/70 has-[:checked]:ring-sky-500',
            'badge' => 'bg-sky-100 text-sky-700',
            'on' => 'bg-sky-500',
            'dot' => 'group-has-[:checked]:border-sky-500 group-has-[:checked]:bg-sky-500',
            'price' => 'text-sky-700',
            'head' => 'text-sky-700',
        ],
        'emerald' => [
            'card' => 'has-[:checked]:border-emerald-500 has-[:checked]:bg-emerald-50/70 has-[:checked]:ring-emerald-500',
            'badge' => 'bg-emerald-100 text-emerald-700',
            'on' => 'bg-emerald-500',
            'dot' => 'group-has-[:checked]:border-emerald-500 group-has-[:checked]:bg-emerald-500',
            'price' => 'text-emerald-700',
            'head' => 'text-emerald-700',
        ],
    ];
    $speedWords = [1 => 'Takes a little longer', 2 => 'Quick', 3 => 'Fastest'];
@endphp

<fieldset class="mt-6">
    <legend class="label">Choose how the AI reads your biodata</legend>

    <div class="grid gap-3 sm:grid-cols-3">
        @foreach ($models as $model)
            @php
                $t = $themes[$model['colour']];
                $photo = array_sum($model['typical']['Photo']) / 2;
            @endphp
            <label class="group relative flex cursor-pointer flex-col rounded-2xl border border-slate-200 bg-white p-4 transition hover:border-slate-300 hover:shadow-sm has-[:checked]:shadow-sm has-[:checked]:ring-1 {{ $t['card'] }}">
                <input type="radio" name="model" value="{{ $model['id'] }}" class="sr-only" @checked($selected === $model['id']) data-model-input>

                <div class="flex items-start justify-between gap-2">
                    <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $t['badge'] }}">{{ $model['badge'] }}</span>
                    <span class="mt-0.5 h-4 w-4 shrink-0 rounded-full border-2 border-slate-300 bg-white {{ $t['dot'] }}" aria-hidden="true"></span>
                </div>

                <span class="mt-3 text-base font-semibold text-slate-900">{{ $model['name'] }}</span>
                <span class="mt-1 text-xs leading-relaxed text-slate-500">{{ $model['note'] }}</span>

                <dl class="mt-4 space-y-2 text-xs">
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-slate-500">Accuracy</dt>
                        <dd class="flex gap-1" aria-label="{{ $model['accuracy'] }} out of 3">
                            @for ($i = 1; $i <= 3; $i++)
                                <span class="h-1.5 w-5 rounded-full {{ $i <= $model['accuracy'] ? $t['on'] : 'bg-slate-200' }}"></span>
                            @endfor
                        </dd>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-slate-500">Speed</dt>
                        <dd class="text-slate-700">{{ $speedWords[$model['speed']] }}</dd>
                    </div>
                </dl>

                <div class="mt-4 border-t border-slate-100 pt-3">
                    <span class="text-xs text-slate-500">About</span>
                    <span class="text-xl font-semibold tabular-nums {{ $t['price'] }}">{{ $rupees($photo) }}</span>
                    <span class="text-xs text-slate-500">per biodata</span>
                    <span class="mt-0.5 block text-xs text-slate-400">
                        ₹100 reads about {{ number_format(floor(100 / ($photo * $inr))) }} biodatas
                    </span>
                </div>
            </label>
        @endforeach
    </div>

    @error('model')
        <p class="mt-2 text-sm text-missing">{{ $message }}</p>
    @enderror
</fieldset>

{{-- Estimate for the chosen file, filled in by upload.js --}}
<div class="mt-4 rounded-2xl border border-slate-200 bg-slate-50/70 p-4 text-sm" data-estimate="{{ json_encode($estimate) }}">
    <div class="flex items-start gap-3">
        <span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg bg-white text-slate-500 ring-1 ring-slate-200" aria-hidden="true">₹</span>
        <div class="min-w-0 flex-1" aria-live="polite">
            <p class="font-medium text-slate-800" data-estimate-title>Pick a file to see what it will cost.</p>
            <p class="mt-0.5 text-slate-500" data-estimate-note>The price depends on the type of file and the number of pages.</p>
        </div>
    </div>

    <details class="mt-3 border-t border-slate-200 pt-3 text-slate-600">
        <summary class="cursor-pointer text-xs font-medium text-brand-600 hover:text-brand-700">Price list and how it's worked out</summary>

        <table class="mt-3 w-full text-xs">
            <thead>
                <tr class="text-left">
                    <th class="pb-2 font-medium text-slate-500">Your file</th>
                    @foreach ($models as $model)
                        <th class="pb-2 text-right font-semibold {{ $themes[$model['colour']]['head'] }}">{{ $model['name'] }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @foreach (array_keys($models[0]['typical']) as $type)
                    <tr>
                        <td class="py-2 text-slate-700">{{ $type }}</td>
                        @foreach ($models as $model)
                            @php [$low, $high] = $model['typical'][$type]; @endphp
                            <td class="py-2 text-right tabular-nums">
                                <span class="text-slate-800">{{ $rupees($low) }}–{{ $rupees($high) }}</span>
                                <span class="block text-[11px] text-slate-400">${{ number_format($low, 3) }}–{{ number_format($high, 3) }}</span>
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>

        <ul class="mt-3 space-y-1.5 text-xs text-slate-500">
            <li>• A bigger file (in MB) does <span class="font-medium text-slate-700">not</span> cost more. Photos are made smaller first, and PDFs are priced by pages.</li>
            <li>• Uploading the same file again is free.</li>
            <li>• Prices are estimates in rupees at ₹{{ $inr }} per US dollar. The exact cost of each upload is saved after it is read.</li>
        </ul>
        <p class="mt-3 text-xs text-slate-400" data-estimate-tech></p>
    </details>
</div>
