<?php

namespace Tests\Feature;

use App\Models\DataEntryJob;
use App\Models\Profile;
use App\Models\User;
use Database\Seeders\LookupSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DuplicateAndProfilesTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(LookupSeeder::class);
        $this->user = User::factory()->create();
    }

    public function test_same_mobile_stops_the_save_until_the_user_decides(): void
    {
        $this->existing(['mobile' => '+91 98765 43210']);
        $job = $this->extractedJob();
        $form = ['first_name' => 'Rahul', 'gender' => 'Male', 'mobile' => '9876543210'];

        $this->actingAs($this->user)->post(route('entries.confirm', $job), $form)
            ->assertRedirect()
            ->assertSessionHas('duplicate_check');
        $this->assertSame(1, Profile::count());

        $this->actingAs($this->user)->get(route('entries.review', $job))
            ->assertSee('This person may already have a profile')
            ->assertSee('Same mobile number');

        $this->actingAs($this->user)->post(route('entries.confirm', $job), $form + ['save_anyway' => 1])
            ->assertRedirect(route('entries.done', $job));
        $this->assertSame(2, Profile::count());
    }

    public function test_same_name_and_birth_date_is_a_softer_warning(): void
    {
        $this->existing(['first_name' => 'Sneha', 'last_name' => 'Joshi', 'dob' => '1998-02-10']);
        $job = $this->extractedJob([
            'first_name' => ['value' => 'sneha', 'status' => 'matched'],
            'last_name' => ['value' => 'Joshi', 'status' => 'matched'],
            'dob' => ['value' => '1998-02-10', 'status' => 'matched'],
        ]);

        $this->actingAs($this->user)->get(route('entries.review', $job))
            ->assertSee('A similar profile already exists')
            ->assertSee('Same name and date of birth');
    }

    public function test_marking_as_duplicate_closes_the_entry_without_saving(): void
    {
        $existing = $this->existing(['mobile' => '9876543210']);
        $job = $this->extractedJob();

        $this->actingAs($this->user)->post(route('entries.discard', $job), ['profile_id' => $existing->id])
            ->assertRedirect(route('entries.index'));

        $job->refresh();
        $this->assertSame(DataEntryJob::DUPLICATE, $job->status);
        $this->assertSame($existing->id, $job->profile_id);
        $this->assertSame(1, Profile::count());
    }

    public function test_staff_see_their_own_profiles_and_admins_see_all(): void
    {
        $mine = $this->existing(['first_name' => 'Mine']);
        $theirs = Profile::create(['first_name' => 'Theirs', 'gender' => 'Female', 'created_by' => User::factory()->create()->id]);

        $this->actingAs($this->user)->get('/profiles')->assertSee('Mine')->assertDontSee('Theirs');
        $this->actingAs($this->user)->get(route('profiles.show', $theirs))->assertNotFound();

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get('/profiles')->assertSee('Mine')->assertSee('Theirs');
        $this->actingAs($admin)->get(route('profiles.show', $mine))->assertOk()->assertSee('Profile #' . $mine->id);
    }

    public function test_export_downloads_csv_and_json(): void
    {
        $this->existing(['first_name' => 'राहुल', 'religion' => 'Hindu']);

        $csv = $this->actingAs($this->user)->get('/profiles/export?format=csv');
        $csv->assertOk();
        $this->assertStringContainsString('first_name', $csv->streamedContent());
        $this->assertStringContainsString('राहुल', $csv->streamedContent());

        $json = json_decode($this->actingAs($this->user)->get('/profiles/export?format=json')->streamedContent(), true);
        $this->assertSame('Hindu', $json[0]['religion']);
    }

    private function existing(array $attributes): Profile
    {
        return Profile::create($attributes + ['first_name' => 'Rahul', 'gender' => 'Male', 'created_by' => $this->user->id]);
    }

    private function extractedJob(array $mapped = ['first_name' => ['value' => 'Rahul', 'status' => 'matched']]): DataEntryJob
    {
        return DataEntryJob::create([
            'user_id' => $this->user->id, 'original_name' => 'b.png', 'file_path' => 'biodata/b.png',
            'mime_type' => 'image/png', 'file_size' => 1, 'status' => DataEntryJob::EXTRACTED, 'mapped_data' => $mapped,
        ]);
    }
}
