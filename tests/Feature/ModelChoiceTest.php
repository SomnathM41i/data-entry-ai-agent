<?php

namespace Tests\Feature;

use App\Models\DataEntryJob;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ModelChoiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Queue::fake();
    }

    public function test_upload_page_lists_models_with_prices(): void
    {
        $this->actingAs(User::factory()->create())->get('/')
            ->assertSee('Opus 5.5')
            ->assertSee('Sonnet 5.5')
            ->assertSee('Haiku 5.5')
            ->assertSee('Typical cost per file type');
    }

    public function test_chosen_model_is_saved_with_the_upload(): void
    {
        $this->actingAs(User::factory()->create())->post('/entries', [
            'biodata' => UploadedFile::fake()->image('b.png'), 'consent' => '1', 'model' => 'claude-haiku-5-5',
        ]);

        $this->assertSame('claude-haiku-5-5', DataEntryJob::first()->model);
    }

    public function test_unknown_models_are_rejected(): void
    {
        $this->actingAs(User::factory()->create())->post('/entries', [
            'biodata' => UploadedFile::fake()->image('b.png'), 'consent' => '1', 'model' => 'gpt-5',
        ])->assertSessionHasErrors('model');
    }
}
