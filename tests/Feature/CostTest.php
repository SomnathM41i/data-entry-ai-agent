<?php

namespace Tests\Feature;

use App\Models\DataEntryJob;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CostTest extends TestCase
{
    use RefreshDatabase;

    public function test_cost_is_worked_out_from_tokens_and_model_price(): void
    {
        // 10k input at $4/M + 1k output at $20/M = $0.04 + $0.02
        $this->assertSame(0.06, DataEntryJob::priceOf('claude-opus-5-5', 10_000, 1_000));
        $this->assertNull(DataEntryJob::priceOf('unknown-model', 10_000, 1_000));
    }

    public function test_admin_sees_cost_and_staff_do_not(): void
    {
        config(['agent.usd_to_inr' => 85]);
        $staff = User::factory()->create();
        DataEntryJob::create([
            'user_id' => $staff->id, 'original_name' => 'a.pdf', 'file_path' => 'x', 'mime_type' => 'application/pdf',
            'file_size' => 1, 'input_tokens' => 10_000, 'output_tokens' => 1_000, 'cost_usd' => 0.06, 'model' => 'claude-opus-5-5',
        ]);

        $this->actingAs(User::factory()->create(['role' => 'admin']))->get('/entries')
            ->assertSee('AI cost today')
            ->assertSee('$0.0600 (≈ ₹5.10)', false);

        $this->actingAs($staff)->get('/entries')->assertDontSee('AI cost');
    }
}
