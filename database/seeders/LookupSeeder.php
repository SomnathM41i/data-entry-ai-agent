<?php

namespace Database\Seeders;

use App\Models\Lookup;
use Illuminate\Database\Seeder;

class LookupSeeder extends Seeder
{
    public function run(): void
    {
        $data = require database_path('data/lookups.php');

        foreach (['gender', 'marital_status', 'religion', 'education', 'occupation', 'income'] as $type) {
            $this->addList($type, $data[$type]);
        }

        foreach ($data['caste'] as $religion => $castes) {
            $parent = Lookup::where('type', 'religion')->where('value', $religion)->firstOrFail();
            $this->addList('caste', $castes, $parent->id);
        }

        foreach ($data['state'] as $state => $districts) {
            $parent = $this->add('state', $state);
            $this->addList('district', $districts, $parent->id);
        }

        $this->addHeights();
    }

    /**
     * Lists come in two shapes: ['A', 'B'] or ['A' => [aliases], ...].
     */
    private function addList(string $type, array $items, ?int $parentId = null): void
    {
        $order = 0;
        foreach ($items as $key => $item) {
            [$value, $aliases] = is_array($item) ? [$key, $item] : [$item, []];
            $this->add($type, $value, $parentId, $aliases, ++$order);
        }
    }

    private function add(string $type, string $value, ?int $parentId = null, array $aliases = [], int $order = 0, ?array $meta = null): Lookup
    {
        return Lookup::updateOrCreate(
            ['type' => $type, 'value' => $value, 'parent_id' => $parentId],
            ['aliases' => $aliases ?: null, 'meta' => $meta, 'sort_order' => $order],
        );
    }

    /**
     * 4'0" to 7'0", stored with the cm value so the matcher can convert.
     */
    private function addHeights(): void
    {
        $order = 0;
        for ($inches = 48; $inches <= 84; $inches++) {
            $label = intdiv($inches, 12) . "' " . ($inches % 12) . '"';
            $cm = (int) round($inches * 2.54);
            $this->add('height', "$label ($cm cm)", null, [], ++$order, ['cm' => $cm]);
        }
    }
}
