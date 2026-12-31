<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SecurityPinTest extends TestCase
{
    use RefreshDatabase;

    public function test_pin_can_be_set_and_verified(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->putJson('/api/v1/me/pin', ['pin' => '1234'])
            ->assertOk();

        $this->postJson('/api/v1/me/pin/verify', ['pin' => '1234'])
            ->assertOk()
            ->assertJsonPath('data.verified', true);

        $this->postJson('/api/v1/me/pin/verify', ['pin' => '0000'])
            ->assertStatus(422);
    }
}