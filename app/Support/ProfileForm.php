<?php

namespace App\Support;

use App\Models\Lookup;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;

/**
 * Everything the review form needs, built from config/profile_fields.php:
 * dropdown options, validation rules, and splitting the submitted data
 * into profile columns and the `details` JSON.
 */
class ProfileForm
{
    private ?Collection $options = null;

    public function sections(): array
    {
        return config('profile_fields');
    }

    public function fields(): array
    {
        return collect($this->sections())->flatMap(fn ($section) => $section['fields'])->all();
    }

    /**
     * Options per lookup type: [['value' => ..., 'label' => ..., 'parent' => ...], ...]
     */
    public function options(): Collection
    {
        if ($this->options) {
            return $this->options;
        }

        $types = collect($this->fields())->pluck('lookup')->filter()->unique();

        return $this->options = Lookup::with('parent')
            ->whereIn('type', $types)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('value')
            ->get()
            ->groupBy('type')
            ->map(fn ($items, $type) => $items->map(fn (Lookup $item) => [
                // Height is saved in cm, everything else as the label itself
                'value' => $type === 'height' ? (string) $item->meta['cm'] : $item->value,
                'label' => $item->value,
                'parent' => $item->parent?->value,
            ])->values());
    }

    public function rules(): array
    {
        $rules = [];

        foreach ($this->fields() as $name => $field) {
            $rule = [($field['required'] ?? false) ? 'required' : 'nullable'];

            if (isset($field['lookup'])) {
                $rule[] = Rule::in($this->options()->get($field['lookup'], collect())->pluck('value'));
            } else {
                array_push($rule, ...match ($field['type'] ?? 'text') {
                    'date' => ['date', 'before:today'],
                    'email' => ['email'],
                    'tel' => ['regex:/^[0-9+\-\s]{7,20}$/'],
                    'textarea' => ['string', 'max:2000'],
                    default => ['string', 'max:150'],
                });
            }

            $rules[$name] = $rule;
        }

        return $rules;
    }

    /**
     * @return array{0: array, 1: array} [profile columns, details]
     */
    public function split(array $data): array
    {
        $columns = array_keys(array_filter($this->fields(), fn ($f) => $f['column'] ?? false));

        return [Arr::only($data, $columns), array_filter(Arr::except($data, $columns), fn ($v) => $v !== null)];
    }
}
