<?php

namespace Tests\Feature;

use App\Jobs\ProcessBiodataJob;
use App\Models\DataEntryJob;
use App\Models\User;
use App\Services\ClaudeExtractor;
use App\Support\UsageLimit;
use Database\Seeders\LookupSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Tests\TestCase;

class MultiplePeopleTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private DataEntryJob $upload;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(LookupSeeder::class);
        Storage::fake('local');
        Storage::disk('local')->put('biodata/three.pdf', '%PDF /Type /Page /Type /Page /Type /Page');

        $this->user = User::factory()->create();
        $this->upload = DataEntryJob::create([
            'user_id' => $this->user->id, 'original_name' => 'three.pdf', 'file_path' => 'biodata/three.pdf',
            'mime_type' => 'application/pdf', 'file_size' => 100,
        ]);
    }

    public function test_each_person_in_a_file_gets_their_own_entry(): void
    {
        $this->extractorReturns([
            ['label' => 'Rahul Patil, page 1', 'first_name' => 'Rahul', 'religion' => 'Hindu'],
            ['label' => 'Sneha Joshi, page 2', 'first_name' => 'Sneha', 'religion' => 'Hindu'],
            ['label' => 'Amit Shinde, page 3', 'first_name' => 'Amit', 'religion' => 'Jain'],
        ]);

        app()->call([new ProcessBiodataJob($this->upload), 'handle']);

        $this->upload->refresh();
        $this->assertSame(DataEntryJob::SPLIT, $this->upload->status);
        $this->assertSame(['Rahul', 'Sneha', 'Amit'], $this->upload->children->pluck('mapped_data.first_name.value')->all());
        $this->assertSame('Jain', $this->upload->children[2]->mapped_data['religion']['value']);
        $this->assertSame('Sneha Joshi, page 2', $this->upload->children[1]->person_label);
        $this->assertTrue($this->upload->children->every(fn ($c) => $c->status === DataEntryJob::EXTRACTED));
    }

    public function test_group_page_lists_everyone_and_each_counts_towards_the_daily_limit(): void
    {
        $this->extractorReturns([
            ['label' => 'Page 1', 'first_name' => 'Rahul'],
            ['label' => 'Page 2', 'first_name' => 'Sneha'],
        ]);
        app()->call([new ProcessBiodataJob($this->upload), 'handle']);

        $this->actingAs($this->user)->get(route('entries.show', $this->upload))
            ->assertOk()
            ->assertSee('This file has 2 people')
            ->assertSee('Rahul')
            ->assertSee('Sneha');

        $this->assertSame(2, app(UsageLimit::class)->usedToday($this->user));
    }

    public function test_single_person_file_works_as_before(): void
    {
        $this->extractorReturns([['label' => 'Page 1', 'first_name' => 'Rahul']]);

        app()->call([new ProcessBiodataJob($this->upload), 'handle']);

        $this->upload->refresh();
        $this->assertSame(DataEntryJob::EXTRACTED, $this->upload->status);
        $this->assertSame(0, $this->upload->children()->count());
    }

    public function test_reuploading_a_multi_person_file_reuses_everyone(): void
    {
        $this->upload->update([
            'file_hash' => 'abc', 'status' => DataEntryJob::SPLIT,
            'extracted_data' => ['people' => [['first_name' => 'Rahul'], ['first_name' => 'Sneha']], 'more' => false],
        ]);
        $again = DataEntryJob::create([
            'user_id' => $this->user->id, 'original_name' => 'three.pdf', 'file_path' => 'biodata/three.pdf',
            'mime_type' => 'application/pdf', 'file_size' => 100, 'file_hash' => 'abc',
        ]);
        $this->app->instance(ClaudeExtractor::class, Mockery::mock(ClaudeExtractor::class)->shouldNotReceive('extract')->getMock());

        app()->call([new ProcessBiodataJob($again), 'handle']);

        $this->assertSame(2, $again->fresh()->children()->count());
        $this->assertTrue($again->fresh()->reused);
    }

    public function test_only_people_within_the_daily_limit_are_read(): void
    {
        $this->user->update(['daily_limit' => 2]);
        $this->extractorReturns([
            ['label' => 'Page 1', 'first_name' => 'Rahul'],
            ['label' => 'Page 2', 'first_name' => 'Sneha'],
            ['label' => 'Page 3', 'first_name' => 'Amit'],
        ]);

        app()->call([new ProcessBiodataJob($this->upload), 'handle']);

        $this->upload->refresh();
        $this->assertSame(['Rahul', 'Sneha'], $this->upload->children->pluck('mapped_data.first_name.value')->all());
        $this->assertSame(1, $this->upload->extracted_data['skipped_for_limit']);
        $this->actingAs($this->user)->get(route('entries.show', $this->upload))->assertSee('1 more biodata in this file was not read');
    }

    public function test_uploading_again_reads_only_the_people_skipped_before(): void
    {
        $this->upload->update([
            'file_hash' => 'abc', 'status' => DataEntryJob::SPLIT, 'created_at' => now()->subDay(),
            'extracted_data' => ['people' => [
                ['label' => 'Page 1', 'first_name' => 'Rahul'],
                ['label' => 'Page 2', 'first_name' => 'Sneha'],
                ['label' => 'Page 3', 'first_name' => 'Amit'],
            ], 'more' => false, 'skipped_for_limit' => 1],
        ]);
        foreach (['Page 1', 'Page 2'] as $label) {
            DataEntryJob::create([
                'user_id' => $this->user->id, 'parent_id' => $this->upload->id, 'person_label' => $label,
                'original_name' => 'three.pdf', 'file_path' => 'biodata/three.pdf', 'mime_type' => 'application/pdf',
                'file_size' => 100, 'status' => DataEntryJob::CONFIRMED, 'created_at' => now()->subDay(),
            ]);
        }
        $again = DataEntryJob::create([
            'user_id' => $this->user->id, 'original_name' => 'three.pdf', 'file_path' => 'biodata/three.pdf',
            'mime_type' => 'application/pdf', 'file_size' => 100, 'file_hash' => 'abc',
        ]);
        $this->app->instance(ClaudeExtractor::class, Mockery::mock(ClaudeExtractor::class)->shouldNotReceive('extract')->getMock());

        app()->call([new ProcessBiodataJob($again), 'handle']);

        $again->refresh();
        $this->assertSame(DataEntryJob::EXTRACTED, $again->status);
        $this->assertSame('Amit', $again->mapped_data['first_name']['value']);
    }

    private function extractorReturns(array $people): void
    {
        $mock = Mockery::mock(ClaudeExtractor::class);
        $mock->shouldReceive('extract')->once()->andReturn($people);
        $this->app->instance(ClaudeExtractor::class, $mock);
    }
}
