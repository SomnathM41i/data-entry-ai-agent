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

        try {
            $extracted = $extractor->extract($reader->contentBlock($this->entry));
        } catch (ExtractionFailed $e) {
            // Retrying won't help with these, so stop here
            $this->fail($e);

            return;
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
