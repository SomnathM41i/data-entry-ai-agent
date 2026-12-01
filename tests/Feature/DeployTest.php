<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeployTest extends TestCase
{
    use RefreshDatabase;

    public function test_page_does_not_exist_without_a_key(): void
    {
        config(['agent.deploy_key' => null]);

        $this->get('/deploy')->assertNotFound();
        $this->get('/deploy/unlock')->assertNotFound();
    }

    public function test_wrong_key_is_rejected(): void
    {
        config(['agent.deploy_key' => 'right-key']);

        $this->get('/deploy')->assertRedirect('/deploy/unlock');
        $this->post('/deploy/unlock', ['key' => 'wrong'])->assertSessionHasErrors('key');
        $this->post('/deploy/run/migrate')->assertRedirect('/deploy/unlock');
    }

    public function test_correct_key_opens_page_and_admin_can_be_created(): void
    {
        config(['agent.deploy_key' => 'right-key']);

        $this->post('/deploy/unlock', ['key' => 'right-key'])->assertRedirect('/deploy');
        $this->get('/deploy')->assertOk()->assertSee('Server checks');

        $this->post('/deploy/admin', [
            'name' => 'Owner', 'email' => 'owner@example.com',
            'password' => 'long-enough-pass', 'password_confirmation' => 'long-enough-pass',
        ])->assertSessionHas('result');

        $this->assertSame('admin', User::where('email', 'owner@example.com')->value('role'));
    }

    public function test_unknown_actions_are_refused(): void
    {
        config(['agent.deploy_key' => 'right-key']);

        $this->withSession(['deploy_unlocked' => true])->post('/deploy/run/db:wipe')->assertNotFound();
    }
}
