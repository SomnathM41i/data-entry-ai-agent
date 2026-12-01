<?php

namespace Tests\Feature;

use App\Exceptions\ExtractionFailed;
use App\Jobs\ProcessBiodataJob;
use App\Models\DataEntryJob;
use App\Models\User;
use App\Services\ClaudeExtractor;
use Database\Seeders\LookupSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Tests\TestCase;

class ProcessBiodataJobTest extends TestCase
{
    use RefreshDatabase;

    private DataEntryJob $entry;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(LookupSeeder::class);
        Storage::fake('local');
        Storage::disk('local')->put('biodata/a.png', 'fake image');

        $this->entry = DataEntryJob::create([
            'user_id' => User::factory()->create()->id,
            'original_name' => 'a.png', 'file_path' => 'biodata/a.png',
            'mime_type' => 'image/png', 'file_size' => 10,
        ]);
    }

    public function test_upload_queues_the_job(): void
    {
        Queue::fake();

        $this->actingAs($this->entry->user)->post('/entries', [
            'biodata' => \Illuminate\Http\UploadedFile::fake()->image('b.png'),
            'consent' => '1',
        ]);

        Queue::assertPushed(ProcessBiodataJob::class);
    }

    public function test_successful_extraction_is_ready_for_review(): void
    {
        $this->fakeExtractor(fn ($mock) => $mock->andReturn([['label' => 'Page 1', 'first_name' => 'Rahul', 'religion' => 'Hindu']]));

        ProcessBiodataJob::dispatchSync($this->entry);

        $this->entry->refresh();
        $this->assertSame(DataEntryJob::EXTRACTED, $this->entry->status);
        $this->assertSame('Rahul', $this->entry->mapped_data['first_name']['value']);
        $this->assertSame('Hindu', $this->entry->extracted_data['religion']);
    }

    public function test_explained_failures_are_shown_to_the_user(): void
    {
        $this->fakeExtractor(fn ($mock) => $mock->andThrow(new ExtractionFailed("This file doesn't look like a biodata.")));

        ProcessBiodataJob::dispatchSync($this->entry);

        $this->entry->refresh();
        $this->assertSame(DataEntryJob::FAILED, $this->entry->status);
        $this->assertSame("This file doesn't look like a biodata.", $this->entry->error);
    }

    private function fakeExtractor(callable $setup): void
    {
        $mock = Mockery::mock(ClaudeExtractor::class);
        $setup($mock->shouldReceive('extract')->once());
        $this->app->instance(ClaudeExtractor::class, $mock);
    }

    public function test_old_files_are_deleted_after_retention_period(): void
    {
        $this->entry->forceFill(['created_at' => now()->subDays(config('agent.retention_days') + 1)])->save();

        $this->artisan('agent:prune')->assertSuccessful();

        Storage::disk('local')->assertMissing('biodata/a.png');
        $this->assertSame('', $this->entry->fresh()->file_path);
    }
}
