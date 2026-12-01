<?php

namespace App\Console\Commands;

use App\Models\DataEntryJob;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Deletes uploaded biodata files and raw AI output after the retention
 * period. Saved profiles are kept; only the source material goes.
 */
class PruneOldEntries extends Command
{
    protected $signature = 'agent:prune';

    protected $description = 'Delete biodata files and AI output older than the retention period';

    public function handle(): int
    {
        $cutoff = now()->subDays(config('agent.retention_days'));
        $disk = Storage::disk(config('agent.upload.disk'));
        $count = 0;

        DataEntryJob::where('created_at', '<', $cutoff)
            ->where(fn ($q) => $q->where('file_path', '!=', '')->orWhereNotNull('extracted_data'))
            ->chunkById(100, function ($jobs) use ($disk, &$count) {
                foreach ($jobs as $job) {
                    if ($job->file_path) {
                        $disk->delete($job->file_path);
                    }
                    $job->update(['file_path' => '', 'extracted_data' => null, 'mapped_data' => null]);
                    $count++;
                }
            });

        $this->info("Cleaned up $count old entries.");

        return self::SUCCESS;
    }
}
