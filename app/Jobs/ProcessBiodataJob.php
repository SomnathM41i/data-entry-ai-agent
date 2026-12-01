<?php

namespace App\Jobs;

use App\Exceptions\ExtractionFailed;
use App\Models\DataEntryJob;
use App\Services\BiodataReader;
use App\Services\ClaudeExtractor;
use App\Services\PeopleImporter;
use App\Support\UsageLimit;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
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

    public function handle(BiodataReader $reader, ClaudeExtractor $extractor, PeopleImporter $importer, UsageLimit $limits): void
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

        // Only as many people as the daily limit still allows; the rest are skipped
        $importer->import($this->entry, $people, $hadMore, $limits->peopleAllowed($this->entry->user));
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
