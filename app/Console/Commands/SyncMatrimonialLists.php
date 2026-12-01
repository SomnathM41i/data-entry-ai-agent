<?php

namespace App\Console\Commands;

use App\Models\Lookup;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Copies the dropdown lists (religion, caste, education...) from the
 * matrimonial website, so profiles use exactly the values that site uses.
 * Only reads from the matrimonial database.
 */
class SyncMatrimonialLists extends Command
{
    protected $signature = 'matrimonial:sync-lists';

    protected $description = 'Copy religion, caste, education, occupation, marital status, state and district lists from the matrimonial website';

    // Extra spellings for values whose wording differs from what biodatas usually say
    private const EXTRA_ALIASES = [
        'marital_status' => [
            'Unmarried' => ['Never Married', 'Single', 'Avivahit'],
            'Widowed' => ['Widow'],
            'Seperated' => ['Separated'],
        ],
    ];

    public function handle(): int
    {
        $db = DB::connection('matrimonial');

        $lists = [
            'religion' => $db->table('religion')->where('status', 'enable')->orderBy('ID')->pluck('Religion')
                ->map(fn ($v) => [$v, null]),
            'caste' => $db->table('caste')->where('status', 'enable')->orderBy('Caste')->get(['Religion', 'Caste'])
                ->map(fn ($r) => [$r->Caste, ['religion', $r->Religion]]),
            // Rows like "----PG Courses----" are group headings, not values
            'education' => $db->table('education')->where('status', 'enable')->where('edu', 'not like', '-%')->orderBy('id')->pluck('edu')
                ->map(fn ($v) => [$v, null]),
            'occupation' => $db->table('occupation')->where('status', 'enable')->orderBy('id')->pluck('occu')
                ->map(fn ($v) => [$v, null]),
            'marital_status' => $db->table('maritial_status')->orderBy('id')->pluck('status')
                ->map(fn ($v) => [$v, null]),
            'state' => $db->table('e_state')->where('cid', 'India')->where('status', 'enable')->orderBy('state')->pluck('state')
                ->map(fn ($v) => [$v, null]),
            'district' => $db->table('e_dist')->where('status', 'enable')->orderBy('dist')->get(['dist', 'sid2'])
                ->map(fn ($r) => [$r->dist, ['state', $r->sid2]]),
        ];

        DB::transaction(function () use ($lists) {
            // Children first, so parents can be removed and re-added
            foreach (array_reverse(array_keys($lists)) as $type) {
                $aliases[$type] = Lookup::where('type', $type)->whereNotNull('aliases')
                    ->get()->mapWithKeys(fn ($l) => [$this->normalise($l->value) => $l->aliases])->all();
                Lookup::where('type', $type)->delete();
            }

            foreach ($lists as $type => $rows) {
                $order = 0;
                $seen = [];

                foreach ($rows as [$value, $parent]) {
                    $value = trim(preg_replace('/\s+/', ' ', (string) $value));
                    $parentId = $parent
                        ? Lookup::where('type', $parent[0])->where('value', trim($parent[1]))->value('id')
                        : null;

                    // Skip blanks, duplicates and children whose parent isn't in the list
                    $key = $parentId . '|' . strtolower($value);
                    if ($value === '' || isset($seen[$key]) || ($parent && ! $parentId)) {
                        continue;
                    }
                    $seen[$key] = true;

                    $extra = self::EXTRA_ALIASES[$type][$value] ?? [];
                    $kept = $aliases[$type][$this->normalise($value)] ?? [];

                    Lookup::create([
                        'type' => $type,
                        'value' => $value,
                        'parent_id' => $parentId,
                        'aliases' => array_values(array_unique([...$kept, ...$extra])) ?: null,
                        'sort_order' => ++$order,
                    ]);
                }

                $this->line(sprintf('%-15s %d values', $type, $order));
            }
        });

        $this->info('Lists copied from the matrimonial website.');

        return self::SUCCESS;
    }

    private function normalise(string $text): string
    {
        return preg_replace('/[^a-z0-9]+/', '', strtolower($text));
    }
}
