<?php

namespace App\Jobs;

use App\Exceptions\ExtractionFailed;
use App\Models\DataEntryJob;
use App\Services\BiodataReader;
use App\Services\ClaudeExtractor;
use App\Services\LookupMatcher;
use App\Support\UsageLimit;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Throwable;

class ProcessBiodataJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 180;

    public function __construct(public DataEntryJob $entry)
    {
    }

    /** Seconds to wait before retrying after a rate limit or network error. */
    public function backoff(): array
    {
        return [15, 60];
    }

    public function handle(BiodataReader $reader, ClaudeExtractor $extractor, LookupMatcher $matcher, UsageLimit $limits): void
    {
        $this->entry->update(['status' => DataEntryJob::PROCESSING, 'attempts' => $this->attempts()]);

        // The exact same file was read before: reuse that result, no AI call needed
        $earlier = $this->entry->file_hash ? DataEntryJob::query()
            ->where('file_hash', $this->entry->file_hash)
            ->whereNull('parent_id')
            ->whereKeyNot($this->entry->id)
            ->whereNotNull('extracted_data')
            ->oldest() // the first read holds everyone in the file
            ->first() : null;

        if ($earlier) {
            [$people, $hadMore] = [$earlier->people(), (bool) ($earlier->extracted_data['more'] ?? false)];
            $this->entry->update(['reused' => true, 'input_tokens' => 0, 'output_tokens' => 0, 'cost_usd' => 0]);

            // In a multi-person file, people already read from an earlier upload
            // (e.g. before the daily limit stopped it) are not read again
            if (count($people) > 1) {
                $done = DataEntryJob::query()
                    ->whereIn('parent_id', DataEntryJob::where('file_hash', $this->entry->file_hash)->whereNull('parent_id')->select('id'))
                    ->pluck('person_label')
                    ->all();
                $people = array_values(array_filter($people, fn ($p) => ! in_array($p['label'] ?? null, $done, true)));

                if ($people === []) {
                    $this->fail(new ExtractionFailed('Everyone in this file has already been read. Find them in History.'));

                    return;
                }
            }
        } else {
            // The model picked on the upload screen, saved with the entry
            $model = $this->entry->model ?? config('agent.anthropic.model');

            try {
                $people = $extractor->extract($reader->contentBlock($this->entry), $model);
            } catch (ExtractionFailed $e) {
                // Retrying won't help with these, so stop here
                $this->fail($e);

                return;
            }

            $hadMore = $extractor->lastHadMore;
            $this->entry->update([
                'input_tokens' => $extractor->lastUsage['input'],
                'output_tokens' => $extractor->lastUsage['output'],
                'model' => $model,
                'cost_usd' => DataEntryJob::priceOf($model, $extractor->lastUsage['input'], $extractor->lastUsage['output']),
            ]);
        }

        $this->entry->update(['status' => DataEntryJob::MATCHING]);

        if (count($people) === 1) {
            $this->entry->update([
                'status' => DataEntryJob::EXTRACTED,
                'person_label' => $people[0]['label'] ?? null,
                'extracted_data' => $people[0],
                'mapped_data' => $matcher->map($people[0]),
                'processed_at' => now(),
            ]);

            return;
        }

        // Several biodatas in one file: one entry per person, each reviewed on its own.
        // Only as many people as the daily limit still allows; the rest are skipped.
        $allowed = $limits->peopleAllowed($this->entry->user);
        $toRead = array_slice($people, 0, $allowed);
        $skipped = count($people) - count($toRead);

        DB::transaction(function () use ($people, $toRead, $skipped, $hadMore, $matcher) {
            foreach ($toRead as $person) {
                DataEntryJob::create([
                    'user_id' => $this->entry->user_id,
                    'parent_id' => $this->entry->id,
                    'person_label' => $person['label'] ?? null,
                    'original_name' => $this->entry->original_name,
                    'file_path' => $this->entry->file_path,
                    'mime_type' => $this->entry->mime_type,
                    'file_size' => $this->entry->file_size,
                    'model' => $this->entry->model,
                    'status' => DataEntryJob::EXTRACTED,
                    'extracted_data' => $person,
                    'mapped_data' => $matcher->map($person),
                    'processed_at' => now(),
                ]);
            }

            $this->entry->update([
                'status' => DataEntryJob::SPLIT,
                // Everyone is kept here so a later re-upload can still reuse them
                'extracted_data' => ['people' => $people, 'more' => $hadMore, 'skipped_for_limit' => $skipped],
                'processed_at' => now(),
            ]);
        });
    }

    public function failed(?Throwable $e): void
    {
        $this->entry->update([
            'status' => DataEntryJob::FAILED,
            'error' => $e instanceof ExtractionFailed
                ? $e->getMessage()
                : 'Something went wrong while reading this biodata. Please try again in a few minutes.',
        ]);
    }
}
