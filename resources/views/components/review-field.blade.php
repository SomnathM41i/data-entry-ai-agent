@props(['name', 'field', 'options', 'mapped'])

@php
    $info = $mapped[$name] ?? null;
    $state = $info['status'] ?? 'missing';
    $value = old($name, $info['value'] ?? null);
    $type = $field['type'] ?? 'text';
    $hasError = $errors->has($name);

    $ring = match (true) {
        $hasError => 'border-red-400 ring-2 ring-red-100',
        $state === 'unsure' => 'border-amber-400 ring-2 ring-amber-100',
        default => '',
    };
@endphp

<div @class(['sm:col-span-2' => $field['wide'] ?? false]) data-field data-state="{{ $state }}">
    <div class="mb-1.5 flex items-center justify-between gap-2">
        <label for="{{ $name }}" class="text-sm font-medium text-slate-700">
            {{ $field['label'] }}
            @if ($field['required'] ?? false)<span class="text-red-500">*</span>@endif
        </label>

        <span class="text-xs font-medium" data-badge>
            @if ($state === 'matched')
                <span class="inline-flex items-center gap-1 text-matched">
                    <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M16.7 5.3a1 1 0 010 1.4l-8 8a1 1 0 01-1.4 0l-4-4a1 1 0 011.4-1.4L8 12.6l7.3-7.3a1 1 0 011.4 0z" clip-rule="evenodd"/></svg>
                    From biodata
                </span>
            @elseif ($state === 'unsure')
                <span class="text-unsure">Please check</span>
            @else
                <span class="text-slate-400">Not found</span>
            @endif
        </span>
        <span class="hidden text-xs font-medium text-brand-600" data-edited-badge>Edited</span>
    </div>

    @if (isset($field['lookup']))
        <select id="{{ $name }}" name="{{ $name }}" @class(['input', $ring])
                @if ($field['parent'] ?? null) data-parent="{{ $field['parent'] }}" @endif
                @required($field['required'] ?? false)>
            <option value="">Select</option>
            @foreach ($options[$field['lookup']] ?? [] as $option)
                <option value="{{ $option['value'] }}" data-parent-value="{{ $option['parent'] }}" @selected((string) $value === $option['value'])>
                    {{ $option['label'] }}
                </option>
            @endforeach
        </select>
    @elseif ($type === 'textarea')
        <textarea id="{{ $name }}" name="{{ $name }}" rows="3" @class(['input', $ring])>{{ $value }}</textarea>
    @else
        <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ $value }}"
               @class(['input', $ring]) @required($field['required'] ?? false)>
    @endif

    @error($name)
        <p class="mt-1.5 text-sm text-missing">{{ $message }}</p>
    @elseif ($state === 'unsure' && filled($info['found'] ?? null))
        <p class="mt-1.5 text-xs text-slate-500" data-hint>
            Biodata says “{{ $info['found'] }}”.
            {{ filled($info['value'] ?? null) ? 'We picked the closest match.' : 'Please choose the right option.' }}
        </p>
    @enderror
</div>
