<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Authentication\Services\SmsSender;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

class FakeSmsSender implements SmsSender
{
    public array $messages = [];

    public function send(string $phone, string $message): void
    {
        $this->messages[] = ['phone' => $phone, 'message' => $message];
    }

    public function lastCode(): string
    {
        preg_match('/\b(\d{6})\b/', end($this->messages)['message'], $m);

        return $m[1];
    }
}

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private FakeSmsSender $sms;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sms = new FakeSmsSender;
        $this->app->instance(SmsSender::class, $this->sms);
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_otp_request_and_verify_creates_user_and_tokens(): void
    {
        $phone = '+22890000001';

        $this->postJson('/api/v1/auth/otp/request', ['phone' => $phone])
            ->assertAccepted()
            ->assertJsonPath('data.phone', $phone);

        $this->assertCount(1, $this->sms->messages);
        $code = $this->sms->lastCode();

        $response = $this->postJson('/api/v1/auth/otp/verify', [
            'phone' => $phone,
            'code' => $code,
            'name' => 'Afi Mensah',
            'device_id' => 'device-1',
            'platform' => 'android',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.account_created', true)
            ->assertJsonStructure([
                'data' => [
                    'user' => ['id', 'phone', 'roles'],
                    'tokens' => ['access_token', 'refresh_token', 'token_type', 'expires_in'],
                ],
            ]);

        $user = User::where('phone', $phone)->firstOrFail();
        $this->assertTrue($user->hasRole('client'));
        $this->assertNotNull($user->phone_verified_at);
        $this->assertDatabaseHas('devices', ['user_id' => $user->id, 'device_id' => 'device-1']);
    }

    public function test_otp_wrong_code_is_rejected(): void
    {
        $phone = '+22890000002';
        $this->postJson('/api/v1/auth/otp/request', ['phone' => $phone]);

        $this->postJson('/api/v1/auth/otp/verify', [
            'phone' => $phone,
            'code' => '000000',
        ])->assertUnprocessable();
    }

    public function test_refresh_token_rotates(): void
    {
        $phone = '+22890000003';
        $this->postJson('/api/v1/auth/otp/request', ['phone' => $phone]);
        $code = $this->sms->lastCode();

        $verify = $this->postJson('/api/v1/auth/otp/verify', ['phone' => $phone, 'code' => $code]);
        $refresh = $verify->json('data.tokens.refresh_token');

        $response = $this->postJson('/api/v1/auth/refresh', ['refresh_token' => $refresh]);
        $response->assertOk()->assertJsonStructure(['data' => ['tokens' => ['access_token', 'refresh_token']]]);

        // L'ancien refresh token est révoqué (usage unique).
        $this->postJson('/api/v1/auth/refresh', ['refresh_token' => $refresh])
            ->assertUnauthorized();
    }

    public function test_me_requires_auth_and_returns_profile(): void
    {
        $this->getJson('/api/v1/me')->assertUnauthorized();

        $phone = '+22890000004';
        $this->postJson('/api/v1/auth/otp/request', ['phone' => $phone]);
        $code = $this->sms->lastCode();
        $token = $this->postJson('/api/v1/auth/otp/verify', ['phone' => $phone, 'code' => $code])
            ->json('data.tokens.access_token');

        $this->withToken($token)->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('data.phone', $phone);
    }

    public function test_access_token_expires(): void
    {
        $phone = '+22890000005';
        $this->postJson('/api/v1/auth/otp/request', ['phone' => $phone]);
        $code = $this->sms->lastCode();
        $token = $this->postJson('/api/v1/auth/otp/verify', ['phone' => $phone, 'code' => $code])
            ->json('data.tokens.access_token');

        // Force l'expiration du token d'accès.
        PersonalAccessToken::query()->update(['expires_at' => now()->subMinute()]);

        $this->withToken($token)->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_pin_set_and_verify(): void
    {
        $phone = '+22890000006';
        $this->postJson('/api/v1/auth/otp/request', ['phone' => $phone]);
        $code = $this->sms->lastCode();
        $token = $this->postJson('/api/v1/auth/otp/verify', ['phone' => $phone, 'code' => $code])
            ->json('data.tokens.access_token');

        $this->withToken($token)->putJson('/api/v1/me/pin', ['pin' => '1234'])
            ->assertOk();

        $this->assertTrue(Hash::check('1234', User::where('phone', $phone)->first()->pin_hash));
    }

    public function test_account_deletion_anonymizes(): void
    {
        $phone = '+22890000007';
        $this->postJson('/api/v1/auth/otp/request', ['phone' => $phone]);
        $code = $this->sms->lastCode();
        $token = $this->postJson('/api/v1/auth/otp/verify', ['phone' => $phone, 'code' => $code])
            ->json('data.tokens.access_token');

        $this->withToken($token)->deleteJson('/api/v1/me')->assertOk();

        $user = User::where('phone', 'deleted:'.User::where('name', 'Compte supprimé')->value('id') ?? 0)->first()
            ?? User::withTrashed()->where('status', 'deleted')->first();
        $this->assertNotNull($user);
        $this->assertSame('deleted', $user->status);
    }
}
