<?php

namespace App\Mcp\Tools;

use App\Models\DataEntryJob;
use App\Services\ClaudeExtractor;
use App\Services\DuplicateChecker;
use App\Services\PeopleImporter;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;

#[Description('Adds 1 to 5 people read from one biodata file as drafts. Returns a review link for each person. Nothing is saved as a profile until an admin reviews it in the app.')]
class AddBiodata extends Tool
{
    public function handle(Request $request, PeopleImporter $importer, DuplicateChecker $duplicates): Response
    {
        $max = config('agent.limits.max_people_per_file');

        $data = $request->validate([
            'file_name' => ['nullable', 'string', 'max:200'],
            'people' => ['required', 'array', 'min:1', "max:$max"],
            'people.*' => ['array'],
            'people.*.first_name' => ['required', 'string', 'max:80'],
        ], [
            'people.max' => "Send at most $max people at a time. Split the rest into another call.",
            'people.*.first_name.required' => 'Every person needs at least a first name.',
        ]);

        // validate() only returns fields that have rules, so read the full list.
        // Keep only known fields, as trimmed strings or null.
        $allowed = ['label', ...array_keys(ClaudeExtractor::FIELDS)];
        $people = array_map(fn (array $person) => array_map(
            fn ($v) => is_scalar($v) && trim((string) $v) !== '' ? trim((string) $v) : null,
            array_intersect_key($person, array_flip($allowed)),
        ), $request->get('people'));

        // All or nothing: if anything fails, no half-saved drafts are left
        // behind, so Claude can safely send the same people again.
        try {
            $entries = DB::transaction(function () use ($request, $data, $people, $importer) {
                $entry = DataEntryJob::create([
                    'user_id' => $request->user()->id,
                    'source' => DataEntryJob::SOURCE_CLAUDE,
                    'original_name' => $data['file_name'] ?? 'Sent from Claude chat',
                    'file_path' => '',
                    'mime_type' => 'text/plain',
                    'file_size' => 0,
                    'status' => DataEntryJob::MATCHING,
                    'cost_usd' => 0,
                ]);

                return $importer->import($entry, $people);
            });
        } catch (\Throwable $e) {
            report($e);

            return Response::error(
                'The app could not save these drafts, and nothing was saved, so it is safe to send them again. '
                . 'Reason: ' . Str::limit($e->getMessage(), 200)
                . '. If this keeps happening, the site admin should open /deploy and run "Create / update database tables".'
            );
        }

        $lines = [count($entries) === 1 ? 'Added 1 draft:' : 'Added ' . count($entries) . ' drafts:'];
        foreach ($entries as $draft) {
            $name = trim(($draft->extracted_data['first_name'] ?? '') . ' ' . ($draft->extracted_data['last_name'] ?? ''));
            $line = "- $name: review at " . route('entries.review', $draft);

            $matches = $duplicates->find(array_map(fn ($f) => $f['value'] ?? null, $draft->mapped_data ?? []));
            if ($matches->isNotEmpty()) {
                $line .= ' (possible duplicate of profile #' . $matches->first()['profile']->id . ': ' . implode(', ', $matches->first()['reasons']) . ')';
            }

            $unsure = collect($draft->mapped_data)->where('status', 'unsure')->keys();
            if ($unsure->isNotEmpty()) {
                $line .= '. Needs checking: ' . $unsure->implode(', ');
            }

            $lines[] = $line;
        }
        $lines[] = 'Open the links to check and save. Nothing is saved until then.';

        return Response::text(implode("\n", $lines));
    }

    public function schema(JsonSchema $schema): array
    {
        $fields = ['label' => $schema->string()->description('Short label to find this person in the file, e.g. "Rahul Patil, page 2"')];
        foreach (ClaudeExtractor::FIELDS as $name => $description) {
            $fields[$name] = $schema->string()->nullable()->description($description);
        }
        $fields['first_name'] = $schema->string()->description(ClaudeExtractor::FIELDS['first_name'])->required();

        return [
            'file_name' => $schema->string()->description('Name of the biodata file, if known'),
            'people' => $schema->array()
                ->items($schema->object($fields))
                ->min(1)
                ->max(config('agent.limits.max_people_per_file'))
                ->description('One entry per bride or groom in the file')
                ->required(),
        ];
    }
}
