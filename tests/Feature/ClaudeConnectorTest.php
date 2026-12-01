<?php

namespace Tests\Feature;

use App\Mcp\Servers\DataEntryServer;
use App\Mcp\Tools\AddBiodata;
use App\Mcp\Tools\GetFormFields;
use App\Models\DataEntryJob;
use App\Models\Profile;
use App\Models\User;
use Database\Seeders\LookupSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClaudeConnectorTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(LookupSeeder::class);
        $this->admin = User::factory()->create(['role' => 'admin']);
    }

    public function test_only_admins_can_open_the_connect_page(): void
    {
        $this->actingAs(User::factory()->create())->get('/connect-claude')->assertForbidden();
        $this->actingAs($this->admin)->get('/connect-claude')->assertOk()->assertSee('Add biodatas from your Claude chat');
    }

    public function test_link_is_shown_once_and_only_its_hash_is_stored(): void
    {
        $this->actingAs($this->admin)->post('/connect-claude')->assertRedirect('/connect-claude');

        $link = session('connector_link');
        $token = basename($link);

        $this->assertStringContainsString('/mcp/', $link);
        $this->assertSame(hash('sha256', $token), $this->admin->fresh()->mcp_token_hash);
        $this->actingAs($this->admin)->get('/connect-claude')->assertSee($token);    // right after creating
        $this->actingAs($this->admin)->get('/connect-claude')->assertDontSee($token); // never again
    }

    public function test_connector_rejects_wrong_old_and_non_admin_links(): void
    {
        $this->postJson('/mcp/' . str_repeat('x', 48), $this->initialize())->assertNotFound();

        // A staff member with a token (e.g. demoted admin) is refused
        User::factory()->create(['mcp_token_hash' => hash('sha256', $staffToken = str_repeat('s', 48))]);
        $this->postJson("/mcp/$staffToken", $this->initialize())->assertNotFound();

        // After disconnecting, the old link stops working
        $this->admin->forceFill(['mcp_token_hash' => hash('sha256', $token = str_repeat('a', 48))])->save();
        $this->postJson("/mcp/$token", $this->initialize())->assertOk();
        $this->actingAs($this->admin)->delete('/connect-claude');
        $this->postJson("/mcp/$token", $this->initialize())->assertNotFound();
    }

    public function test_claude_gets_the_fields_and_allowed_values(): void
    {
        DataEntryServer::actingAs($this->admin)->tool(GetFormFields::class)
            ->assertOk()
            ->assertSee(['first_name', 'religion', 'Maratha', 'Sangli']);
    }

    public function test_add_biodata_creates_drafts_with_review_links(): void
    {
        DataEntryServer::actingAs($this->admin)->tool(AddBiodata::class, [
            'file_name' => 'two-people.pdf',
            'people' => [
                ['label' => 'Page 1', 'first_name' => 'Rahul', 'last_name' => 'Patil', 'religion' => 'Hindu', 'caste' => '96 Kuli Maratha'],
                ['label' => 'Page 2', 'first_name' => 'Sneha', 'last_name' => 'Joshi', 'education' => 'B.E. Computer'],
            ],
        ])->assertOk()->assertSee(['Added 2 drafts', 'Rahul Patil', 'Sneha Joshi', '/review', 'education']);

        $upload = DataEntryJob::whereNull('parent_id')->firstOrFail();
        $this->assertSame(DataEntryJob::SOURCE_CLAUDE, $upload->source);
        $this->assertSame(DataEntryJob::SPLIT, $upload->status);
        $this->assertSame(['Rahul', 'Sneha'], $upload->children->pluck('mapped_data.first_name.value')->all());
        $this->assertSame('Maratha', $upload->children[0]->mapped_data['caste']['value']);
        $this->assertSame(0, Profile::count()); // drafts only
    }

    public function test_add_biodata_warns_about_possible_duplicates(): void
    {
        Profile::create(['first_name' => 'Rahul', 'gender' => 'Male', 'mobile' => '9876543210', 'created_by' => $this->admin->id]);

        DataEntryServer::actingAs($this->admin)->tool(AddBiodata::class, [
            'people' => [['first_name' => 'Rahul', 'mobile' => '+91 98765 43210']],
        ])->assertOk()->assertSee('possible duplicate of profile #1');
    }

    public function test_add_biodata_limits_people_per_call(): void
    {
        $people = array_fill(0, 6, ['first_name' => 'Someone']);

        DataEntryServer::actingAs($this->admin)->tool(AddBiodata::class, ['people' => $people])
            ->assertHasErrors();
        $this->assertSame(0, DataEntryJob::count());
    }

    public function test_drafts_from_claude_open_on_the_review_screen(): void
    {
        DataEntryServer::actingAs($this->admin)->tool(AddBiodata::class, ['people' => [['first_name' => 'Rahul']]]);
        $draft = DataEntryJob::firstOrFail();

        $this->actingAs($this->admin)->get(route('entries.review', $draft))
            ->assertOk()
            ->assertSee('Sent from Claude chat');
        $this->actingAs($this->admin)->get('/entries')->assertSee('via Claude');
    }

    private function initialize(): array
    {
        return [
            'jsonrpc' => '2.0', 'id' => 1, 'method' => 'initialize',
            'params' => ['protocolVersion' => '2025-06-18', 'capabilities' => (object) [], 'clientInfo' => ['name' => 'test', 'version' => '1']],
        ];
    }
}
