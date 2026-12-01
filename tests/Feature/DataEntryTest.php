<?php

namespace Tests\Feature;

use App\Models\DataEntryJob;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DataEntryTest extends TestCase
{
    use RefreshDatabase;

    public function test_upload_creates_job_and_opens_progress_screen(): void
    {
        Storage::fake('local');
        Queue::fake();
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/entries', [
            'biodata' => UploadedFile::fake()->create('biodata.pdf', 200, 'application/pdf'),
            'consent' => '1',
        ]);

        $job = DataEntryJob::firstOrFail();
        $response->assertRedirect(route('entries.show', $job));
        Storage::disk('local')->assertExists($job->file_path);
        $this->assertSame($user->id, $job->user_id);
    }

    public function test_upload_requires_consent_and_valid_file(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/entries', ['biodata' => UploadedFile::fake()->create('virus.exe', 10)])
            ->assertSessionHasErrors(['biodata', 'consent']);
    }

    public function test_users_cannot_see_other_users_jobs(): void
    {
        $owner = User::factory()->create();
        $job = DataEntryJob::create([
            'user_id' => $owner->id, 'original_name' => 'a.pdf', 'file_path' => 'biodata/a.pdf',
            'mime_type' => 'application/pdf', 'file_size' => 100,
        ]);

        $this->actingAs(User::factory()->create())->get(route('entries.show', $job))->assertNotFound();
        $this->actingAs($owner)->getJson(route('entries.status', $job))
            ->assertOk()->assertJson(['status' => 'uploaded', 'done' => false]);
    }

    public function test_history_shows_only_own_uploads_unless_admin(): void
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);

        foreach ([$alice, $bob] as $owner) {
            DataEntryJob::create([
                'user_id' => $owner->id, 'original_name' => "{$owner->name}-biodata.pdf",
                'file_path' => 'biodata/x.pdf', 'mime_type' => 'application/pdf', 'file_size' => 1,
            ]);
        }

        $this->actingAs($alice)->get('/entries')
            ->assertSee("{$alice->name}-biodata.pdf")
            ->assertDontSee("{$bob->name}-biodata.pdf");

        $this->actingAs($admin)->get('/entries')
            ->assertSee("{$alice->name}-biodata.pdf")
            ->assertSee("{$bob->name}-biodata.pdf");
    }
}
