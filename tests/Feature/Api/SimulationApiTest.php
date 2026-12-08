<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SimulationApiTest extends TestCase
{
    use RefreshDatabase;

    private string $base = '/api/v1/simulasi';

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setTime(12, 0));
        Http::preventStrayRequests();
        $this->actingAs(User::factory()->create(['subscription_ends_at' => now()->addDay()]));
    }

    protected function tearDown(): void
    {
        $this->travelBack();
        parent::tearDown();
    }

    private function sep(array $changes = [], string $requestId = 'visit-001'): array
    {
        return [
            'request_id' => $requestId,
            'request' => ['t_sep' => array_replace_recursive([
                'noKartu' => '0001234567890',
                'tglSep' => today()->toDateString(),
                'ppkPelayanan' => 'SIM-RS',
                'jnsPelayanan' => '2',
                'noMR' => 'SIM-001',
                'diagAwal' => 'J06',
                'poli' => ['tujuan' => 'INT', 'eksekutif' => '0'],
                'rujukan' => ['noRujukan' => 'RJK-SIM-001', 'tglRujukan' => today()->toDateString()],
                'catatan' => 'Kunjungan simulasi',
                'user' => 'simulator',
            ], $changes)],
        ];
    }

    private function booking(array $changes = []): array
    {
        return array_replace([
            'kodebooking' => 'SIM-BOOK-001',
            'jenispasien' => 'JKN',
            'nomorkartu' => '0001234567890',
            'nik' => '3201010101010001',
            'nohp' => '080000000001',
            'kodepoli' => 'INT',
            'namapoli' => 'PENYAKIT DALAM',
            'kodedokter' => '12345',
            'namadokter' => 'DOKTER SIMULASI',
            'pasienbaru' => 0,
            'norm' => 'SIM-001',
            'tanggalperiksa' => today()->toDateString(),
            'jampraktek' => '08:00-16:00',
            'jeniskunjungan' => 1,
            'nomorreferensi' => 'RJK-SIM-001',
            'nomorantrean' => 'INT-001',
            'angkaantrean' => 1,
            'estimasidilayani' => now()->getTimestampMs(),
            'sisakuotajkn' => 19,
            'kuotajkn' => 20,
            'sisakuotanonjkn' => 10,
            'kuotanonjkn' => 10,
        ], $changes);
    }

    private function task(int $id, int $offset = 0, string $booking = 'SIM-BOOK-001'): array
    {
        return ['kodebooking' => $booking, 'taskid' => $id, 'waktu' => now()->getTimestampMs() + $offset];
    }

    public function test_sep_lifecycle_persists_saved_fields_and_cancellation_tombstone(): void
    {
        $created = $this->postJson($this->base.'/bpjs/sep', $this->sep())
            ->assertOk()->assertHeader('X-Gateway-Mode', 'mock-simulation')
            ->assertJsonPath('metaData.code', '200')->assertJsonPath('response.sep.status', 'AKTIF');
        $number = $created->json('response.sep.noSep');
        $this->assertStringStartsWith('SIM-', $number);
        $this->getJson($this->base.'/bpjs/sep?no_sep='.$number)
            ->assertOk()->assertJsonPath('response.sep.poli.tujuan', 'INT');
        $this->putJson($this->base.'/bpjs/sep', ['request' => ['t_sep' => [
            'noSep' => $number, 'user' => 'editor', 'catatan' => 'Diubah',
        ]]])->assertOk()->assertJsonPath('response.sep.catatan', 'Diubah')
            ->assertJsonPath('response.sep.noKartu', '0001234567890');
        $this->deleteJson($this->base.'/bpjs/sep', ['request' => ['t_sep' => [
            'noSep' => $number, 'user' => 'editor',
        ]]])->assertOk()->assertJsonPath('response.sep.status', 'BATAL');
        $this->getJson($this->base.'/bpjs/sep?no_sep='.$number)
            ->assertOk()->assertJsonPath('response.sep.status', 'BATAL')->assertJsonPath('response.sep.catatan', 'Diubah');
        $this->putJson($this->base.'/bpjs/sep', ['request' => ['t_sep' => [
            'noSep' => $number, 'user' => 'editor', 'catatan' => 'Tidak boleh',
        ]]])->assertStatus(409)->assertJsonPath('metaData.code', '409');
        $this->deleteJson($this->base.'/bpjs/sep', ['request' => ['t_sep' => [
            'noSep' => $number, 'user' => 'editor',
        ]]])->assertStatus(409);
        Http::assertNothingSent();
    }

    public function test_sep_request_id_is_stable_and_conflicts_for_changed_payload(): void
    {
        $first = $this->postJson($this->base.'/bpjs/sep', $this->sep())->assertOk()->json('response.sep.noSep');
        $this->postJson($this->base.'/bpjs/sep', $this->sep())
            ->assertOk()->assertJsonPath('response.sep.noSep', $first);
        $this->postJson($this->base.'/bpjs/sep', $this->sep(['catatan' => 'Berbeda']))
            ->assertStatus(409)->assertJsonPath('metaData.code', '409');
        $this->assertSame(1, DB::table('simulation_records')->where('kind', 'sep')->count());
        $missing = $this->sep();
        unset($missing['request_id']);
        $this->postJson($this->base.'/bpjs/sep', $missing)->assertStatus(422);
        $this->postJson($this->base.'/bpjs/sep', $this->sep([], str_repeat('x', 101)))->assertStatus(422);
    }

    public function test_records_and_idempotency_keys_are_owned_by_authenticated_client(): void
    {
        $payload = $this->sep();
        $sep = $this->postJson($this->base.'/bpjs/sep', $payload)->assertOk()->json('response.sep.noSep');
        $this->postJson($this->base.'/antrol/antrean', $this->booking())->assertOk();
        $this->actingAs(User::factory()->create(['subscription_ends_at' => now()->addDay()]));
        $this->getJson($this->base.'/bpjs/sep?no_sep='.$sep)->assertNotFound();
        $this->putJson($this->base.'/bpjs/sep', ['request' => ['t_sep' => ['noSep' => $sep, 'user' => 'other']]])->assertNotFound();
        $this->deleteJson($this->base.'/bpjs/sep', ['request' => ['t_sep' => ['noSep' => $sep, 'user' => 'other']]])->assertNotFound();
        $this->getJson($this->base.'/antrol/antrean?kodebooking=SIM-BOOK-001')->assertNotFound();
        $this->postJson($this->base.'/antrol/task', $this->task(3))->assertNotFound();
        $this->postJson($this->base.'/antrol/batal', ['kodebooking' => 'SIM-BOOK-001', 'keterangan' => 'other'])->assertNotFound();
        $other = $this->postJson($this->base.'/bpjs/sep', $payload)->assertOk()->json('response.sep.noSep');
        $this->assertNotSame($sep, $other);
        $this->postJson($this->base.'/antrol/antrean', $this->booking())->assertOk();
        $this->assertSame(4, DB::table('simulation_records')->whereIn('kind', ['sep', 'antrol'])->count());
    }

    public function test_synthetic_fixtures_and_referral_failures_are_meaningful(): void
    {
        $this->getJson($this->base.'/bpjs/peserta?nomor=3201010101010001&tipe=2')->assertOk()
            ->assertJsonPath('response.peserta.noKartu', '0001234567890')
            ->assertJsonPath('response.peserta.nama', 'PASIEN SIMULASI KIRANA');
        $this->getJson($this->base.'/bpjs/peserta?nomor=0001234567891&tipe=1')->assertOk()
            ->assertJsonPath('response.peserta.statusPeserta.kode', '1');
        $this->getJson($this->base.'/bpjs/peserta?nomor=9999999999999&tipe=1')
            ->assertStatus(201)->assertJsonPath('metaData.code', '201')->assertJsonPath('response', null);
        $this->getJson($this->base.'/bpjs/rujukan/detail?no_rujukan=RJK-SIM-001')->assertOk()
            ->assertJsonPath('response.rujukan.tglKunjungan', today()->toDateString())
            ->assertJsonPath('response.rujukan.tglBerlaku', today()->addDays(90)->toDateString());
        $this->getJson($this->base.'/bpjs/rujukan/list?nomor=0001234567890')->assertOk()
            ->assertJsonPath('response.rujukan.0.noKunjungan', 'RJK-SIM-001');
        foreach (['RJK-SIM-002', 'RJK-SIM-003'] as $referral) {
            $this->postJson($this->base.'/bpjs/sep', $this->sep(['rujukan' => ['noRujukan' => $referral]]))
                ->assertStatus(422)->assertJsonPath('metaData.code', '422');
        }
        $this->postJson($this->base.'/bpjs/sep', $this->sep(['noKartu' => '0001234567891']))->assertStatus(422);
        $this->postJson($this->base.'/bpjs/sep', $this->sep(['poli' => ['tujuan' => 'ANA']]))->assertStatus(422);
        $this->postJson($this->base.'/bpjs/sep', $this->sep(['tglSep' => today()->addDay()->toDateString()]))->assertStatus(422);
        $this->postJson($this->base.'/bpjs/sep', $this->sep(['jnsPelayanan' => '3']))->assertStatus(422);
        $this->assertSame(0, DB::table('simulation_records')->where('kind', 'sep')->count());
    }

    public function test_booking_duplicates_preserve_saved_state_and_changed_payload_conflicts(): void
    {
        $payload = $this->booking();
        $this->postJson($this->base.'/antrol/antrean', $payload)->assertOk()
            ->assertJsonPath('response.status', 'AKTIF')->assertJsonPath('response.last_task', null);
        $this->postJson($this->base.'/antrol/task', $this->task(3, -1000))->assertOk();
        $this->postJson($this->base.'/antrol/antrean', $payload)->assertOk()
            ->assertJsonPath('response.last_task', 3);
        $this->postJson($this->base.'/antrol/antrean', $this->booking(['angkaantrean' => 2]))
            ->assertStatus(409)->assertJsonPath('metaData.code', '409');
        $this->getJson($this->base.'/antrol/antrean?kodebooking=SIM-BOOK-001')->assertOk()
            ->assertJsonPath('response.namapoli', 'PENYAKIT DALAM')->assertJsonPath('response.tasks.0.taskid', 3);
        $this->assertSame(1, DB::table('simulation_records')->where('kind', 'antrol')->count());
        $this->assertSame(0, DB::table('antreans')->count());
        Http::assertNothingSent();
    }

    public function test_tasks_follow_old_patient_sequence_and_optional_pharmacy(): void
    {
        $this->postJson($this->base.'/antrol/antrean', $this->booking())->assertOk();
        $this->postJson($this->base.'/antrol/task', $this->task(4, -5000))->assertStatus(409);
        $this->postJson($this->base.'/antrol/task', $this->task(3, -5000))->assertOk();
        $this->postJson($this->base.'/antrol/task', $this->task(3, -5000))->assertOk()
            ->assertJsonCount(1, 'response.tasks');
        $this->postJson($this->base.'/antrol/task', $this->task(3, -4000))->assertStatus(409);
        $this->postJson($this->base.'/antrol/task', $this->task(4, -5000))->assertStatus(422);
        $this->postJson($this->base.'/antrol/task', $this->task(4, 60001))->assertStatus(422);
        $this->postJson($this->base.'/antrol/task', $this->task(4, -4000))->assertOk();
        $this->postJson($this->base.'/antrol/task', $this->task(5, -3000))->assertOk()->assertJsonPath('response.status', 'SELESAI');
        $this->getJson($this->base.'/antrol/antrean?kodebooking=SIM-BOOK-001')->assertOk()->assertJsonPath('response.last_task', 5);
        $this->postJson($this->base.'/antrol/task', $this->task(7, -1000))->assertStatus(409);
        $this->postJson($this->base.'/antrol/task', $this->task(6, -2000))->assertOk()->assertJsonPath('response.status', 'AKTIF');
        $this->postJson($this->base.'/antrol/task', $this->task(7, -1000))->assertOk()->assertJsonPath('response.status', 'SELESAI');
        $this->postJson($this->base.'/antrol/task', $this->task(7, -1000))->assertOk()->assertJsonCount(5, 'response.tasks');
        $this->postJson($this->base.'/antrol/batal', ['kodebooking' => 'SIM-BOOK-001', 'keterangan' => 'Selesai'])->assertStatus(409);
    }

    public function test_new_patient_starts_at_task_one_and_cancel_is_terminal(): void
    {
        $this->postJson($this->base.'/antrol/antrean', $this->booking(['pasienbaru' => 1]))->assertOk();
        $this->postJson($this->base.'/antrol/task', $this->task(3, -5000))->assertStatus(409);
        $this->postJson($this->base.'/antrol/task', $this->task(1, -5000))->assertOk();
        $this->postJson($this->base.'/antrol/task', $this->task(2, -4000))->assertOk();
        $this->postJson($this->base.'/antrol/batal', ['kodebooking' => 'SIM-BOOK-001', 'keterangan' => 'Pasien batal'])
            ->assertOk()->assertJsonPath('response.status', 'BATAL');
        $this->postJson($this->base.'/antrol/task', $this->task(3, -3000))->assertStatus(409);
        $this->postJson($this->base.'/antrol/task', $this->task(2, -4000))->assertStatus(409);
        $this->postJson($this->base.'/antrol/batal', ['kodebooking' => 'SIM-BOOK-001', 'keterangan' => 'Batal lagi'])->assertStatus(409);
        $this->getJson($this->base.'/antrol/antrean?kodebooking=SIM-BOOK-001')->assertOk()
            ->assertJsonPath('response.status', 'BATAL')->assertJsonPath('response.last_task', 2);
    }

    public function test_referral_dates_stay_stable_across_days_and_old_sep_can_update(): void
    {
        $original = today()->toDateString();
        $number = $this->postJson($this->base.'/bpjs/sep', $this->sep())->assertOk()->json('response.sep.noSep');
        $this->travel(1)->days();
        $this->getJson($this->base.'/bpjs/rujukan/detail?no_rujukan=RJK-SIM-001')->assertOk()
            ->assertJsonPath('response.rujukan.tglKunjungan', $original);
        $this->putJson($this->base.'/bpjs/sep', ['request' => ['t_sep' => [
            'noSep' => $number, 'user' => 'editor', 'catatan' => 'Besok',
        ]]])->assertOk()->assertJsonPath('response.sep.tglSep', $original);
        $this->postJson($this->base.'/bpjs/sep', $this->sep([
            'tglSep' => $original, 'rujukan' => ['tglRujukan' => $original],
        ]))->assertOk()->assertJsonPath('response.sep.noSep', $number);
    }

    public function test_queue_allocation_tracks_clinic_doctor_date_and_never_reuses_cancelled_sequence(): void
    {
        $payload = $this->booking(['kuotajkn' => 2, 'sisakuotajkn' => 1, 'kodedokter' => 12345]);
        $this->postJson($this->base.'/antrol/antrean', $payload)->assertOk()
            ->assertJsonPath('response.nomorantrean', 'SIM-INT-001')->assertJsonPath('response.sisakuotajkn', 1);
        $second = array_replace($payload, ['kodebooking' => 'SIM-BOOK-002']);
        $this->postJson($this->base.'/antrol/antrean', $second)->assertOk()
            ->assertJsonPath('response.angkaantrean', 2)->assertJsonPath('response.sisakuotajkn', 0);
        $third = array_replace($payload, ['kodebooking' => 'SIM-BOOK-003']);
        $this->postJson($this->base.'/antrol/antrean', $third)->assertStatus(409);
        $this->postJson($this->base.'/antrol/batal', ['kodebooking' => 'SIM-BOOK-001', 'keterangan' => 'Batal'])->assertOk();
        $this->postJson($this->base.'/antrol/antrean', $third)->assertOk()
            ->assertJsonPath('response.nomorantrean', 'SIM-INT-003')->assertJsonPath('response.sisakuotajkn', 0);
        $this->postJson($this->base.'/antrol/antrean', $second)->assertOk()->assertJsonPath('response.angkaantrean', 2);
        $this->postJson($this->base.'/antrol/antrean', array_replace($payload, ['kodebooking' => 'SIM-OTHER', 'kodedokter' => 54321]))
            ->assertOk()->assertJsonPath('response.angkaantrean', 1);
    }

    public function test_new_patient_can_complete_all_seven_tasks_and_old_patient_can_start_at_one(): void
    {
        $this->postJson($this->base.'/antrol/antrean', $this->booking(['pasienbaru' => 1]))->assertOk();
        for ($task = 1; $task <= 7; $task++) {
            $this->postJson($this->base.'/antrol/task', $this->task($task, -8000 + $task * 1000))->assertOk()
                ->assertJsonPath('response.last_task', $task);
        }
        $this->getJson($this->base.'/antrol/antrean?kodebooking=SIM-BOOK-001')->assertOk()
            ->assertJsonPath('response.status', 'SELESAI')->assertJsonCount(7, 'response.tasks');
        $this->postJson($this->base.'/antrol/antrean', $this->booking(['kodebooking' => 'SIM-OLD']))->assertOk();
        $this->postJson($this->base.'/antrol/task', $this->task(1, -1000, 'SIM-OLD'))->assertOk();
    }

    public function test_invalid_booking_and_task_payloads_do_not_mutate_state(): void
    {
        foreach ([['sisakuotajkn' => 21], ['jampraktek' => '16:00-08:00'], ['nik' => '3201010101010002'], ['pasienbaru' => 2], ['nomorreferensi' => 'RJK-SIM-002'], ['nomorreferensi' => 'RJK-SIM-003'], ['nomorreferensi' => ''], ['kodepoli' => 'ANA']] as $change) {
            $this->postJson($this->base.'/antrol/antrean', $this->booking($change))->assertStatus(422);
        }
        $this->postJson($this->base.'/antrol/antrean', $this->booking())->assertOk();
        $this->postJson($this->base.'/antrol/task', $this->task(8))->assertStatus(422);
        $this->postJson($this->base.'/antrol/task', $this->task(3, -86400000))->assertStatus(422);
        $this->getJson($this->base.'/antrol/antrean?kodebooking=SIM-BOOK-001')->assertOk()
            ->assertJsonPath('response.last_task', null)->assertJsonCount(0, 'response.tasks');
    }

    public function test_simulator_rejects_missing_auth_even_with_legacy_test_bypass(): void
    {
        auth()->forgetGuards();
        $this->getJson($this->base.'/bpjs/peserta?nomor=0001234567890&tipe=1')->assertUnauthorized()
            ->assertHeader('X-Gateway-Mode', 'mock-simulation')->assertJsonPath('metaData.code', '401');
    }
}
