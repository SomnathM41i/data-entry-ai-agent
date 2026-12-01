<?php

namespace Tests\Feature;

use App\Jobs\ProcessBiodataJob;
use App\Models\DataEntryJob;
use App\Models\User;
use App\Services\ClaudeExtractor;
use Database\Seeders\LookupSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Tests\TestCase;

class UsageLimitTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Queue::fake();
    }

    public function test_user_is_stopped_at_their_daily_limit(): void
    {
        $user = User::factory()->create(['daily_limit' => 2]);
        $this->uploadsFor($user, 2);

        $this->actingAs($user)->post('/entries', $this->upload())
            ->assertSessionHasErrors(['biodata' => "You've reached today's limit of 2 uploads. You can upload again tomorrow."]);

        $this->actingAs($user)->get('/')->assertSee('0 of 2 uploads left today');
    }

    public function test_yesterdays_uploads_do_not_count(): void
    {
        $user = User::factory()->create(['daily_limit' => 1]);
        $this->uploadsFor($user, 1, now()->subDay());

        $this->actingAs($user)->post('/entries', $this->upload())->assertSessionHasNoErrors();
    }

    public function test_site_wide_cap_stops_everyone(): void
    {
        config(['agent.limits.daily_total' => 3]);
        $this->uploadsFor(User::factory()->create(), 3);

        $this->actingAs(User::factory()->create())->post('/entries', $this->upload())
            ->assertSessionHasErrors('biodata');
    }

    public function test_same_file_twice_reuses_the_first_result_without_calling_the_ai(): void
    {
        $this->seed(LookupSeeder::class);
        Storage::disk('local')->put('biodata/a.png', 'x');
        $user = User::factory()->create();

        $first = $this->uploadsFor($user, 1)[0];
        $first->update(['file_hash' => 'same', 'extracted_data' => ['first_name' => 'Rahul'], 'status' => DataEntryJob::EXTRACTED]);
        $second = DataEntryJob::create([
            'user_id' => $user->id, 'original_name' => 'copy.png', 'file_path' => 'biodata/a.png',
            'mime_type' => 'image/png', 'file_size' => 1, 'file_hash' => 'same',
        ]);

        $this->app->instance(ClaudeExtractor::class, Mockery::mock(ClaudeExtractor::class)->shouldNotReceive('extract')->getMock());
        app()->call([new ProcessBiodataJob($second), 'handle']);

        $second->refresh();
        $this->assertTrue($second->reused);
        $this->assertSame(DataEntryJob::EXTRACTED, $second->status);
        $this->assertSame('Rahul', $second->mapped_data['first_name']['value']);
    }

    private function uploadsFor(User $user, int $count, $at = null): array
    {
        return collect(range(1, $count))->map(fn () => DataEntryJob::forceCreate([
            'user_id' => $user->id, 'original_name' => 'a.png', 'file_path' => 'biodata/a.png',
            'mime_type' => 'image/png', 'file_size' => 1, 'created_at' => $at ?? now(),
        ]))->all();
    }

    private function upload(): array
    {
        return ['biodata' => UploadedFile::fake()->image('b.png'), 'consent' => '1'];
    }
}
