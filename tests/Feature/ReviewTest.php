<?php

namespace Tests\Feature;

use App\Models\DataEntryJob;
use App\Models\User;
use Database\Seeders\LookupSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(LookupSeeder::class);
        Storage::fake('local');
        $this->user = User::factory()->create();
    }

    public function test_review_page_shows_extracted_details(): void
    {
        $job = $this->extractedJob();

        $this->actingAs($this->user)->get(route('entries.review', $job))
            ->assertOk()
            ->assertSee('Review profile')
            ->assertSee('value="Rahul"', false)
            ->assertSee('Biodata says “B.E. Computer”', false);
    }

    public function test_confirm_saves_profile_with_details(): void
    {
        $job = $this->extractedJob();

        $this->actingAs($this->user)->post(route('entries.confirm', $job), [
            'first_name' => 'Rahul',
            'last_name' => 'Patil',
            'gender' => 'Male',
            'dob' => '1996-08-14',
            'height_cm' => '173',
            'religion' => 'Hindu',
            'caste' => 'Maratha',
            'education' => 'B.E. / B.Tech',
            'father_name' => 'Suresh Patil',
        ])->assertRedirect(route('entries.done', $job));

        $job->refresh();
        $this->assertSame(DataEntryJob::CONFIRMED, $job->status);
        $this->assertSame('Rahul', $job->profile->first_name);
        $this->assertSame(173, (int) $job->profile->height_cm);
        $this->assertSame('Suresh Patil', $job->profile->details['father_name']);
    }

    public function test_values_outside_our_lists_are_rejected(): void
    {
        $job = $this->extractedJob();

        $this->actingAs($this->user)->post(route('entries.confirm', $job), [
            'first_name' => 'Rahul',
            'gender' => 'Male',
            'religion' => 'Made Up',
        ])->assertSessionHasErrors('religion');

        $this->assertSame(DataEntryJob::EXTRACTED, $job->fresh()->status);
    }

    private function extractedJob(): DataEntryJob
    {
        return DataEntryJob::create([
            'user_id' => $this->user->id,
            'original_name' => 'biodata.png',
            'file_path' => 'biodata/x.png',
            'mime_type' => 'image/png',
            'file_size' => 10,
            'status' => DataEntryJob::EXTRACTED,
            'mapped_data' => [
                'first_name' => ['value' => 'Rahul', 'status' => 'matched'],
                'education' => ['value' => 'B.E. / B.Tech', 'status' => 'unsure', 'found' => 'B.E. Computer'],
            ],
        ]);
    }
}
