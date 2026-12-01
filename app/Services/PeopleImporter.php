<?php

namespace App\Services;

use App\Models\DataEntryJob;
use Illuminate\Support\Facades\DB;

/**
 * Turns the people read from one file into entries ready for review.
 * Used by the upload job (AI via API) and by the Claude connector.
 */
class PeopleImporter
{
    public function __construct(private LookupMatcher $matcher)
    {
    }

    /**
     * @param  DataEntryJob  $entry  The upload (root entry) the people came from
     * @param  list<array<string, ?string>>  $people  One array per person, each with an optional 'label'
     * @param  int|null  $allowed  Read at most this many people (daily limit); null = all
     * @return list<DataEntryJob>  The entries to review
     */
    public function import(DataEntryJob $entry, array $people, bool $hadMore = false, ?int $allowed = null): array
    {
        if (count($people) === 1) {
            $entry->update([
                'status' => DataEntryJob::EXTRACTED,
                'person_label' => $people[0]['label'] ?? null,
                'extracted_data' => $people[0],
                'mapped_data' => $this->matcher->map($people[0]),
                'processed_at' => now(),
            ]);

            return [$entry];
        }

        // Several biodatas in one file: one entry per person, each reviewed on its own
        $toRead = array_slice($people, 0, $allowed ?? count($people));
        $skipped = count($people) - count($toRead);

        return DB::transaction(function () use ($entry, $people, $toRead, $skipped, $hadMore) {
            $children = [];

            foreach ($toRead as $person) {
                $children[] = DataEntryJob::create([
                    'user_id' => $entry->user_id,
                    'parent_id' => $entry->id,
                    'source' => $entry->source,
                    'person_label' => $person['label'] ?? null,
                    'original_name' => $entry->original_name,
                    'file_path' => $entry->file_path,
                    'mime_type' => $entry->mime_type,
                    'file_size' => $entry->file_size,
                    'model' => $entry->model,
                    'status' => DataEntryJob::EXTRACTED,
                    'extracted_data' => $person,
                    'mapped_data' => $this->matcher->map($person),
                    'processed_at' => now(),
                ]);
            }

            $entry->update([
                'status' => DataEntryJob::SPLIT,
                // Everyone is kept here so a later re-upload can still reuse them
                'extracted_data' => ['people' => $people, 'more' => $hadMore, 'skipped_for_limit' => $skipped],
                'processed_at' => now(),
            ]);

            return $children;
        });
    }
}
