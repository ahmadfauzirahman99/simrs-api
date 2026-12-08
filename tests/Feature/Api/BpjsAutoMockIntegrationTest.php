<?php

namespace Tests\Feature\Api;

use App\Models\User;
use App\Services\Bpjs\BridgingV3;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BpjsAutoMockIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_postman_request_with_x_mock_mode_header_returns_mock_response(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('test-token')->plainTextToken;

        $response = $this->withHeaders([
            'Authorization' => "Bearer {$token}",
            'X-Mock-Mode' => 'true',
        ])->getJson('/api/v1/bpjs/peserta?nomor=0001234567890&tipe=1');

        $response->assertOk()
            ->assertJsonPath('metaData.code', '200')
            ->assertJsonStructure([
                'metaData' => ['code', 'message'],
                'response' => ['peserta'],
            ])
            ->assertHeader('X-Gateway-Mode', 'mock-simulation');
    }

    public function test_postman_request_fallback_to_mock_when_bpjs_unconfigured(): void
    {
        // Set konfigurasi BPJS kembali ke dummy placeholder bawaan (.env.example)
        config([
            'services.bpjs_v3.base_url' => 'URL_BPJS_V3',
            'services.bpjs_v3.cons_id' => 'CONS_ID_BPJS_V3',
            'services.bpjs_v3.secret_key' => 'SECRET_KEY_BP',
        ]);

        $user = User::factory()->create();
        $token = $user->createToken('test-token')->plainTextToken;

        // Tanpa header X-Mock-Mode pun, sistem otomatis fallback ke mock response daripada melempar cURL error 500
        $response = $this->withHeaders([
            'Authorization' => "Bearer {$token}",
        ])->getJson('/api/v1/bpjs/peserta?nomor=0001234567890&tipe=1');

        $response->assertOk()
            ->assertJsonPath('metaData.code', '200')
            ->assertHeader('X-Gateway-Mode', 'mock-simulation');
    }

    public function test_curated_rujukan_endpoints_return_generated_mocks_without_calling_bpjs(): void
    {
        config([
            'services.bpjs_v3.base_url' => 'URL_BPJS_V3',
            'services.bpjs_v3.cons_id' => 'CONS_ID_BPJS_V3',
            'services.bpjs_v3.secret_key' => 'SECRET_KEY_BP',
        ]);

        $this->mock(BridgingV3::class, function ($mock) {
            $mock->shouldReceive('queryGetRujukan')->andReturnSelf();
            $mock->shouldReceive('queryMultiRujukan')->andReturnSelf();
            $mock->shouldReceive('getDataJumlahSepRujukan')->andReturnSelf();
            $mock->shouldNotReceive('exec');
        });

        $user = User::factory()->create();
        $token = $user->createToken('test-token')->plainTextToken;
        $this->withHeaders([
            'Authorization' => "Bearer {$token}",
            'X-Mock-Mode' => 'true',
        ]);

        foreach ([
            'detail?no_rujukan=0138U0200926P000001&faskes=1' => 'rujukan',
            'detail?no_rujukan=0138U0200926P000001&faskes=2' => 'rujukan',
            'list?nomor=0001234567890&tipe=1' => 'rujukan',
            'list?nomor=0001234567890&tipe=2' => 'rujukan',
            'jumlah-sep?no_rujukan=0138U0200926P000001&jenis=1' => 'jumlahSEP',
            'jumlah-sep?no_rujukan=0138U0200926P000001&jenis=2' => 'jumlahSEP',
        ] as $endpoint => $responseKey) {
            $this->getJson('/api/v1/bpjs/rujukan/' . $endpoint)
                ->assertOk()
                ->assertJsonPath('metaData.code', '200')
                ->assertJsonStructure(['response' => [$responseKey]])
                ->assertHeader('X-Gateway-Mode', 'mock-simulation');
        }
    }
}
