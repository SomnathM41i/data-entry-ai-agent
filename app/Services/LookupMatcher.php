<?php

namespace App\Services;

use App\Models\Lookup;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Turns what the AI read into values for the review form.
 *
 * Every field gets: value (what goes in the form), found (what the
 * biodata said) and status: matched, unsure or missing.
 */
class LookupMatcher
{
    // Below this similarity (0-100) we don't suggest a value at all
    private const MIN_SIMILARITY = 75;

    private array $cache = [];

    public function map(array $extracted): array
    {
        $result = [];

        foreach (config('profile_fields') as $section) {
            foreach ($section['fields'] as $name => $field) {
                $result[$name] = match (true) {
                    $name === 'height_cm' => $this->height($extracted['height'] ?? null),
                    $name === 'income' => $this->income($extracted['income'] ?? null),
                    $name === 'dob' => $this->date($extracted['dob'] ?? null),
                    isset($field['lookup']) => $this->lookup(
                        $field['lookup'],
                        $extracted[$name] ?? null,
                        isset($field['parent']) ? ($result[$field['parent']]['value'] ?? null) : null,
                    ),
                    default => $this->text($extracted[$name] ?? null),
                };
            }
        }

        return $result;
    }

    private function lookup(string $type, ?string $text, ?string $parentValue = null): array
    {
        if ($text === null) {
            return $this->missing();
        }

        $options = $this->options($type)
            ->when($parentValue, fn ($all) => $all->where('parent', $parentValue));

        $needle = $this->normalise($text);
        $best = null;
        $bestScore = 0;

        foreach ($options as $option) {
            foreach ($option['names'] as $name) {
                if ($name === $needle) {
                    return $this->matched($option['value'], $text);
                }

                similar_text($needle, $name, $score);
                // "96 kuli maratha" should still find "maratha",
                // and "B.E. Computer" should find "BE"
                if (strlen($name) >= 4 && str_contains($needle, $name)) {
                    $score = max($score, 90);
                } elseif (strlen($name) >= 2 && str_starts_with($needle, $name)) {
                    $score = max($score, 80);
                }

                if ($score > $bestScore) {
                    [$best, $bestScore] = [$option['value'], $score];
                }
            }
        }

        return $bestScore >= self::MIN_SIMILARITY
            ? $this->unsure($best, $text)
            : $this->unsure(null, $text);
    }

    private function height(?string $text): array
    {
        if ($text === null) {
            return $this->missing();
        }

        $cm = null;
        $s = strtolower($text);

        if (preg_match('/(\d{3})\s*cm/', $s, $m)) {
            $cm = (int) $m[1];
        } elseif (preg_match('/(\d)\s*(?:\'|’|ft|feet|foot)\s*(\d{1,2})?/', $s, $m)) {
            $cm = (int) round(((int) $m[1] * 12 + (int) ($m[2] ?? 0)) * 2.54);
        } elseif (preg_match('/^(\d)\.(\d{1,2})/', $s, $m)) {
            // "5.8" in a biodata almost always means 5 ft 8 in
            $cm = (int) round(((int) $m[1] * 12 + (int) $m[2]) * 2.54);
        }

        if (! $cm) {
            return $this->unsure(null, $text);
        }

        $nearest = $this->options('height')->sortBy(fn ($o) => abs((int) $o['value'] - $cm))->first();

        return abs((int) $nearest['value'] - $cm) <= 2
            ? $this->matched($nearest['value'], $text)
            : $this->unsure($nearest['value'], $text);
    }

    /**
     * Converts "9 LPA", "75,000 per month", "Rs 6,00,000" to a bracket like "5 - 10 Lakh".
     */
    private function income(?string $text): array
    {
        if ($text === null) {
            return $this->missing();
        }

        $s = strtolower(str_replace(',', '', $text));
        if (! preg_match('/(\d+(?:\.\d+)?)/', $s, $m)) {
            return $this->unsure(null, $text);
        }

        $number = (float) $m[1];
        $lakh = match (true) {
            (bool) preg_match('/lakh|lac|lpa|\bl\b/', $s) => $number,
            (bool) preg_match('/crore|cr\b/', $s) => $number * 100,
            (bool) preg_match('/\bk\b|thousand/', $s) => $number / 100,
            default => $number / 100000,
        };
        $monthly = (bool) preg_match('/month|pm\b|p\.m/', $s);
        if ($monthly) {
            $lakh *= 12;
        }

        $bracket = match (true) {
            $lakh < 2 => 'Up to 2 Lakh',
            $lakh < 5 => '2 - 5 Lakh',
            $lakh < 10 => '5 - 10 Lakh',
            $lakh < 15 => '10 - 15 Lakh',
            $lakh < 25 => '15 - 25 Lakh',
            $lakh < 50 => '25 - 50 Lakh',
            default => '50 Lakh +',
        };

        // A monthly figure we multiplied up is worth a second look
        return $monthly ? $this->unsure($bracket, $text) : $this->matched($bracket, $text);
    }

    private function date(?string $text): array
    {
        if ($text === null) {
            return $this->missing();
        }

        try {
            $date = Carbon::createFromFormat('!Y-m-d', $text);
        } catch (\Throwable) {
            return $this->unsure(null, $text);
        }

        $age = $date->age;

        // Outside a sensible marriage age range usually means a misread year
        return $age >= 18 && $age <= 80 && ! $date->isFuture()
            ? $this->matched($date->toDateString(), $text)
            : $this->unsure($date->toDateString(), $text);
    }

    private function text(?string $text): array
    {
        return $text === null ? $this->missing() : $this->matched($text, $text);
    }

    /**
     * @return Collection<int, array{value: string, parent: ?string, names: string[]}>
     */
    private function options(string $type): Collection
    {
        return $this->cache[$type] ??= Lookup::with('parent')->ofType($type)->get()->map(fn (Lookup $l) => [
            'value' => $type === 'height' ? (string) $l->meta['cm'] : $l->value,
            'parent' => $l->parent?->value,
            'names' => array_map($this->normalise(...), [$l->value, ...($l->aliases ?? [])]),
        ]);
    }

    private function normalise(string $text): string
    {
        return preg_replace('/[^a-z0-9]+/', '', strtolower($text));
    }

    private function matched(string $value, string $found): array
    {
        return ['value' => $value, 'status' => 'matched', 'found' => $found];
    }

    private function unsure(?string $value, string $found): array
    {
        return ['value' => $value, 'status' => 'unsure', 'found' => $found];
    }

    private function missing(): array
    {
        return ['value' => null, 'status' => 'missing', 'found' => null];
    }
}
