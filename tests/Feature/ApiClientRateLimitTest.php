<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ApiClientRateLimitTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        Cache::flush();
    }

    private function makeClient(string $email): string
    {
        $user = User::create([
            'name' => $email,
            'email' => $email,
            'password' => Hash::make('password123'),
        ]);
        $user->assignRole('client');

        return $user->createToken('default-key')->plainTextToken;
    }

    private function callApi(array $headers, string $ip = '10.0.0.1')
    {
        return $this->withHeaders($headers)
            ->withServerVariables(['REMOTE_ADDR' => $ip])
            ->getJson('/api/v1/');
    }

    public function test_x_api_key_clients_behind_same_ip_get_separate_limits(): void
    {
        $tokenA = $this->makeClient('a@rs.id');
        $tokenB = $this->makeClient('b@rs.id');

        $this->callApi(['X-API-KEY' => $tokenA])->assertHeader('X-RateLimit-Remaining', '119');
        // Client B di IP yang sama tidak boleh ikut memakai jatah client A.
        $this->callApi(['X-API-KEY' => $tokenB])->assertHeader('X-RateLimit-Remaining', '119');
    }

    public function test_same_client_shares_limit_across_ips_and_header_styles(): void
    {
        $token = $this->makeClient('a@rs.id');

        $this->callApi(['X-API-KEY' => $token], '10.0.0.1')->assertHeader('X-RateLimit-Remaining', '119');
        $this->callApi(['Authorization' => "Bearer {$token}"], '10.0.0.2')->assertHeader('X-RateLimit-Remaining', '118');
        $this->callApi(['X-API-KEY' => $token], '10.0.0.3')->assertHeader('X-RateLimit-Remaining', '117');
    }

    public function test_regenerated_token_keeps_client_limit_bucket(): void
    {
        $user = User::create(['name' => 'c', 'email' => 'c@rs.id', 'password' => Hash::make('password123')]);
        $user->assignRole('client');

        $this->callApi(['X-API-KEY' => $user->createToken('k1')->plainTextToken])->assertHeader('X-RateLimit-Remaining', '119');
        // Ganti token tidak boleh me-reset jatah per menit.
        $this->callApi(['X-API-KEY' => $user->createToken('k2')->plainTextToken])->assertHeader('X-RateLimit-Remaining', '118');
    }

    public function test_random_invalid_tokens_do_not_get_fresh_buckets(): void
    {
        $this->callApi(['Authorization' => 'Bearer palsu-1'])->assertStatus(401)->assertHeader('X-RateLimit-Remaining', '119');
        // Token acak baru dari IP yang sama tetap memakai jatah IP tersebut.
        $this->callApi(['Authorization' => 'Bearer palsu-2'])->assertStatus(401)->assertHeader('X-RateLimit-Remaining', '118');
    }

    public function test_trial_quota_counts_every_request_and_blocks_after_limit(): void
    {
        $this->travelTo(now('Asia/Jakarta')->setDate(2026, 12, 8)->setTime(23, 59, 30));
        config(['app.standalone' => false]);
        $token = $this->makeClient('trial@rs.id');
        $user = User::where('email', 'trial@rs.id')->first();
        $key = "client_req_{$user->id}_" . now('Asia/Jakarta')->format('Y-m-d');
        Cache::put($key, 48, 30);

        $this->callApi(['X-API-KEY' => $token])->assertOk()->assertHeader('X-Quota-Remaining', '1');
        $this->callApi(['X-API-KEY' => $token])->assertOk()->assertHeader('X-Quota-Remaining', '0');
        $this->callApi(['X-API-KEY' => $token])->assertStatus(429)
            ->assertJsonPath('metaData.error', 'daily_quota_exceeded')
            ->assertJsonPath('retry_after_seconds', 30)
            ->assertJsonPath('response.quota_used', 50)
            ->assertJsonPath('response.quota_limit', 50)
            ->assertJsonStructure(['response' => ['upgrade_url']])
            ->assertHeader('Retry-After', '30')
            ->assertHeader('X-Quota-Type', 'trial-50/day')
            ->assertHeader('X-Quota-Remaining', '0');

        // Request yang ditolak tidak ikut terhitung sebagai pemakaian.
        $this->assertSame(50, (int) Cache::get($key));
        $this->travel(31)->seconds();
        $this->callApi(['X-API-KEY' => $token])->assertOk()->assertHeader('X-Quota-Remaining', '49');
        $this->travelBack();
    }

    public function test_valid_client_receives_json_on_121st_request_then_recovers(): void
    {
        $this->travelTo(now()->startOfMinute());
        config(['app.standalone' => true]);
        $token = $this->makeClient('rate@rs.id');

        for ($i = 0; $i < 120; $i++) {
            $this->callApi(['X-API-KEY' => $token])->assertOk();
        }

        $this->flushHeaders()->withHeaders(['X-API-KEY' => $token])
            ->get('/api/v1/')
            ->assertStatus(429)
            ->assertHeader('Content-Type', 'application/json')
            ->assertHeader('Retry-After', '60')
            ->assertJsonPath('metaData.error', 'rate_limit_exceeded')
            ->assertJsonPath('retry_after_seconds', 60);

        $this->travel(61)->seconds();
        $this->callApi(['X-API-KEY' => $token])->assertOk()->assertHeader('X-RateLimit-Remaining', '119');
        $this->travelBack();
    }

    public function test_invalid_auth_production_throttle_preserves_rolling_window(): void
    {
        $this->travelTo(now()->startOfMinute());
        $this->app->instance('env', 'production');

        try {
            for ($i = 0; $i < 25; $i++) {
                $this->callApi(['X-API-KEY' => 'invalid-test-key'])->assertStatus(401);
            }

            $this->callApi(['X-API-KEY' => 'invalid-test-key'])->assertStatus(429)
                ->assertJsonPath('metaData.error', 'invalid_api_key_attempts')
                ->assertJsonPath('retry_after_seconds', 600)
                ->assertHeader('Retry-After', '600');

            $this->travel(599)->seconds();
            $this->callApi(['X-API-KEY' => 'invalid-test-key'])->assertStatus(429)
                ->assertJsonPath('metaData.error', 'invalid_api_key_attempts');
            $this->travel(601)->seconds();
            $this->callApi(['X-API-KEY' => 'invalid-test-key'])->assertStatus(401);
        } finally {
            $this->app->instance('env', 'testing');
            $this->travelBack();
        }
    }
}
