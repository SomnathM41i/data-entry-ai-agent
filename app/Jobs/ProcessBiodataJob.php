<?php

namespace App\Jobs;

use App\Exceptions\ExtractionFailed;
use App\Models\DataEntryJob;
use App\Services\BiodataReader;
use App\Services\ClaudeExtractor;
use App\Services\LookupMatcher;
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

    public function handle(BiodataReader $reader, ClaudeExtractor $extractor, LookupMatcher $matcher): void
    {
        $this->entry->update(['status' => DataEntryJob::PROCESSING, 'attempts' => $this->attempts()]);

        // The exact same file was read before: reuse that result, no AI call needed
        $earlier = $this->entry->file_hash ? DataEntryJob::query()
            ->where('file_hash', $this->entry->file_hash)
            ->whereKeyNot($this->entry->id)
            ->whereNotNull('extracted_data')
            ->latest()
            ->first() : null;

        if ($earlier) {
            $extracted = $earlier->extracted_data;
            $this->entry->update(['reused' => true, 'input_tokens' => 0, 'output_tokens' => 0, 'cost_usd' => 0]);
        } else {
            // The model picked on the upload screen, saved with the entry
            $model = $this->entry->model ?? config('agent.anthropic.model');

            try {
                $extracted = $extractor->extract($reader->contentBlock($this->entry), $model);
            } catch (ExtractionFailed $e) {
                // Retrying won't help with these, so stop here
                $this->fail($e);

                return;
            }

            $this->entry->update([
                'input_tokens' => $extractor->lastUsage['input'],
                'output_tokens' => $extractor->lastUsage['output'],
                'model' => $model,
                'cost_usd' => DataEntryJob::priceOf($model, $extractor->lastUsage['input'], $extractor->lastUsage['output']),
            ]);
        }

        $this->entry->update(['status' => DataEntryJob::MATCHING, 'extracted_data' => $extracted]);

        $this->entry->update([
            'status' => DataEntryJob::EXTRACTED,
            'mapped_data' => $matcher->map($extracted),
            'processed_at' => now(),
        ]);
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
