<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Bpjs\Sep\InsertSepRequest;
use Closure;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Support\Carbon;

class SimulationController extends Controller
{
    public function peserta(Request $request): JsonResponse
    {
        $this->userId($request);
        $this->validate($request->query(), [
            'nomor' => ['required', 'string', 'max:16'],
            'tipe' => ['required', 'in:1,2'],
        ]);
        $peserta = $this->participant($request->query('nomor'), (string) $request->query('tipe'));

        return $this->reply(['peserta' => $peserta]);
    }

    public function rujukanDetail(Request $request): JsonResponse
    {
        $this->userId($request);
        $this->validate($request->query(), ['no_rujukan' => ['required', 'string', 'max:100']]);

        return $this->reply(['rujukan' => $this->referral($request->query('no_rujukan'))]);
    }

    public function rujukanList(Request $request): JsonResponse
    {
        $this->userId($request);
        $this->validate($request->query(), ['nomor' => ['required', 'string', 'max:16']]);
        $peserta = $this->participant($request->query('nomor'));
        $numbers = $peserta['noKartu'] === '0001234567890' ? ['RJK-SIM-001', 'RJK-SIM-002'] : ['RJK-SIM-003'];

        return $this->reply(['rujukan' => array_map(fn ($number) => $this->referral($number), $numbers)]);
    }

    public function sepCreate(Request $request): JsonResponse
    {
        $this->validate($request->all(), ['request_id' => ['required', 'string', 'max:100']]);
        $this->validate($request->all(), (new InsertSepRequest)->rules());
        $payload = $request->input('request.t_sep');
        unset($payload['noSep'], $payload['status']);

        return $this->locked($request, function (int $userId) use ($request, $payload) {
            $hash = $this->hash($payload);
            $existing = DB::table('simulation_records')->where('user_id', $userId)
                ->where('kind', 'sep')->where('request_id', $request->input('request_id'))->first();
            if ($existing) {
                $this->sameRequest($existing->request_hash, $hash);

                return $this->reply(['sep' => $this->payload($existing)]);
            }

            $this->validateSep($payload);
            $sep = array_merge($payload, ['noSep' => 'SIM-'.Str::uuid(), 'status' => 'AKTIF']);
            $this->store($userId, 'sep', $sep['noSep'], $hash, $sep, $request->input('request_id'));

            return $this->reply(['sep' => $sep]);
        });
    }

    public function sepRead(Request $request): JsonResponse
    {
        $this->validate($request->query(), ['no_sep' => ['required', 'string', 'max:100']]);
        $record = $this->record($this->userId($request), 'sep', $request->query('no_sep'));

        return $this->reply(['sep' => $this->payload($record)]);
    }

    public function sepUpdate(Request $request): JsonResponse
    {
        $this->validateSepIdentity($request);

        return $this->locked($request, function (int $userId) use ($request) {
            $record = $this->record($userId, 'sep', $request->input('request.t_sep.noSep'));
            $sep = $this->payload($record);
            $this->active($sep);
            $sep = array_replace_recursive($sep, $request->input('request.t_sep'));
            $sep['status'] = 'AKTIF';
            $this->validate(['request' => ['t_sep' => $sep]], (new InsertSepRequest)->rules());
            $this->validateSep($sep);
            $this->save($record->id, $sep);

            return $this->reply(['sep' => $sep]);
        });
    }

    public function sepCancel(Request $request): JsonResponse
    {
        $this->validateSepIdentity($request);

        return $this->locked($request, function (int $userId) use ($request) {
            $record = $this->record($userId, 'sep', $request->input('request.t_sep.noSep'));
            $sep = $this->payload($record);
            $this->active($sep);
            $sep['status'] = 'BATAL';
            $sep['user'] = $request->input('request.t_sep.user');
            if ($request->filled('request.t_sep.alasan')) {
                $sep['alasan'] = $request->input('request.t_sep.alasan');
            }
            $this->save($record->id, $sep);

            return $this->reply(['sep' => $sep]);
        });
    }

    public function antreanCreate(Request $request): JsonResponse
    {
        $payload = $this->validate($request->all(), [
            'kodebooking' => ['required', 'string', 'max:100'],
            'jenispasien' => ['required', 'in:JKN,NON JKN'],
            'nomorkartu' => ['required_if:jenispasien,JKN', 'nullable', 'string', 'regex:/^\d{13}$/'],
            'nik' => ['required', 'string', 'regex:/^\d{16}$/'],
            'nohp' => ['required', 'string', 'regex:/^\+?[0-9]{8,15}$/'],
            'kodepoli' => ['required', 'string', 'max:20'],
            'namapoli' => ['required', 'string', 'max:100'],
            'kodedokter' => ['required', 'integer', 'min:1'],
            'namadokter' => ['required', 'string', 'max:100'],
            'pasienbaru' => ['required', 'integer', 'in:0,1'],
            'norm' => ['required', 'string', 'max:100'],
            'tanggalperiksa' => ['required', 'date_format:Y-m-d'],
            'jampraktek' => ['required', 'regex:/^([01][0-9]|2[0-3]):[0-5][0-9]-([01][0-9]|2[0-3]):[0-5][0-9]$/'],
            'jeniskunjungan' => ['required', 'integer', 'between:1,4'],
            'nomorreferensi' => ['present', 'required_if:jenispasien,JKN', 'nullable', 'string', 'max:100'],
            'nomorantrean' => ['required', 'string', 'max:20'],
            'angkaantrean' => ['required', 'integer', 'min:1'],
            'estimasidilayani' => ['required', 'integer', 'min:1'],
            'sisakuotajkn' => ['required', 'integer', 'min:0', 'lte:kuotajkn'],
            'kuotajkn' => ['required', 'integer', 'min:0'],
            'sisakuotanonjkn' => ['required', 'integer', 'min:0', 'lte:kuotanonjkn'],
            'kuotanonjkn' => ['required', 'integer', 'min:0'],
        ]);
        if (substr($payload['jampraktek'], 0, 5) >= substr($payload['jampraktek'], 6, 5)) {
            $this->fail('Jam selesai praktik harus setelah jam mulai.', 422);
        }
        if ($payload['jenispasien'] === 'JKN') {
            $peserta = $this->participant($payload['nomorkartu']);
            $this->activeParticipant($peserta);
            if ($peserta['nik'] !== $payload['nik']) {
                $this->fail('NIK tidak sesuai dengan peserta simulasi.', 422);
            }
            $this->validateReferral($payload['nomorreferensi'], $payload['nomorkartu'], $payload['tanggalperiksa'], $payload['kodepoli']);
        }

        return $this->locked($request, function (int $userId) use ($payload) {
            $hash = $this->hash($payload);
            $existing = DB::table('simulation_records')->where('user_id', $userId)
                ->where('kind', 'antrol')->where('external_id', $payload['kodebooking'])->first();
            if ($existing) {
                $this->sameRequest($existing->request_hash, $hash);

                return $this->reply($this->payload($existing));
            }
            $sequence = 0;
            $used = ['JKN' => 0, 'NON JKN' => 0];
            $scope = $this->allocationScope($payload);
            foreach (DB::table('simulation_records')->where('user_id', $userId)->where('kind', 'antrol')
                ->where('allocation_scope', $scope)->select('payload')->cursor() as $record) {
                $saved = $this->payload($record);
                $sequence = max($sequence, (int) $saved['angkaantrean']);
                if ($saved['status'] !== 'BATAL') {
                    $used[$saved['jenispasien']]++;
                }
            }
            $capacity = (int) $payload[$payload['jenispasien'] === 'JKN' ? 'kuotajkn' : 'kuotanonjkn'];
            if ($used[$payload['jenispasien']] >= $capacity) {
                $this->fail('Kuota antrean untuk poli, dokter, dan tanggal ini sudah penuh.', 409);
            }
            $used[$payload['jenispasien']]++;
            $payload['angkaantrean'] = $sequence + 1;
            $payload['nomorantrean'] = 'SIM-'.$payload['kodepoli'].'-'.str_pad((string) ($sequence + 1), 3, '0', STR_PAD_LEFT);
            $payload['sisakuotajkn'] = max(0, (int) $payload['kuotajkn'] - $used['JKN']);
            $payload['sisakuotanonjkn'] = max(0, (int) $payload['kuotanonjkn'] - $used['NON JKN']);
            $antrean = array_merge($payload, ['status' => 'AKTIF', 'last_task' => null, 'tasks' => []]);
            $this->store($userId, 'antrol', $payload['kodebooking'], $hash, $antrean);

            return $this->reply($antrean);
        });
    }

    public function antreanRead(Request $request): JsonResponse
    {
        $this->validate($request->query(), ['kodebooking' => ['required', 'string', 'max:100']]);

        return $this->reply($this->payload($this->record($this->userId($request), 'antrol', $request->query('kodebooking'))));
    }

    public function task(Request $request): JsonResponse
    {
        $data = $this->validate($request->all(), [
            'kodebooking' => ['required', 'string', 'max:100'],
            'taskid' => ['required', 'integer', 'between:1,7'],
            'waktu' => ['required', 'integer', 'min:1'],
        ]);

        return $this->locked($request, function (int $userId) use ($data) {
            $record = $this->record($userId, 'antrol', $data['kodebooking']);
            $antrean = $this->payload($record);
            $this->active($antrean);
            $task = (int) $data['taskid'];
            $time = (int) $data['waktu'];
            foreach ($antrean['tasks'] as $saved) {
                if ($saved['taskid'] === $task) {
                    if ($saved['waktu'] !== $time) {
                        $this->fail('Task sudah tersimpan dengan waktu berbeda.', 409);
                    }

                    return $this->reply($antrean);
                }
            }
            $expected = $antrean['last_task'] === null ? ((int) $antrean['pasienbaru'] === 0 && $task === 3 ? 3 : 1) : $antrean['last_task'] + 1;
            if ($task !== $expected) {
                $this->fail('Urutan task tidak valid. Task berikutnya: '.$expected.'.', 409);
            }
            if ($time > now()->getTimestampMs() + 60000) {
                $this->fail('Waktu task tidak boleh lebih dari 60 detik di masa depan.', 422);
            }
            $previous = end($antrean['tasks']);
            if ($previous && $time <= $previous['waktu']) {
                $this->fail('Waktu task harus setelah task sebelumnya.', 422);
            }
            if (Carbon::createFromTimestampMs($time, config('app.timezone'))->toDateString() !== $antrean['tanggalperiksa']) {
                $this->fail('Tanggal task harus sama dengan tanggal periksa.', 422);
            }
            $antrean['tasks'][] = ['taskid' => $task, 'waktu' => $time];
            $antrean['last_task'] = $task;
            $antrean['status'] = in_array($task, [5, 7], true) ? 'SELESAI' : 'AKTIF';
            $this->save($record->id, $antrean);

            return $this->reply($antrean);
        });
    }

    public function antreanCancel(Request $request): JsonResponse
    {
        $data = $this->validate($request->all(), [
            'kodebooking' => ['required', 'string', 'max:100'],
            'keterangan' => ['required', 'string', 'max:1000'],
        ]);

        return $this->locked($request, function (int $userId) use ($data) {
            $record = $this->record($userId, 'antrol', $data['kodebooking']);
            $antrean = $this->payload($record);
            $this->active($antrean);
            if ($antrean['last_task'] !== null && $antrean['last_task'] >= 5) {
                $this->fail('Antrean selesai tidak dapat dibatalkan.', 409);
            }
            $antrean['status'] = 'BATAL';
            $antrean['keterangan'] = $data['keterangan'];
            $this->save($record->id, $antrean);

            return $this->reply($antrean);
        });
    }

    private function validateSepIdentity(Request $request): void
    {
        $this->validate($request->all(), [
            'request.t_sep' => ['required', 'array'],
            'request.t_sep.noSep' => ['required', 'string', 'max:100'],
            'request.t_sep.user' => ['required', 'string', 'max:100'],
            'request.t_sep.alasan' => ['sometimes', 'nullable', 'string', 'max:1000'],
        ]);
    }

    private function validateSep(array $sep): void
    {
        $this->validate($sep, [
            'noKartu' => ['required', 'string', 'regex:/^\d{13}$/'],
            'tglSep' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'jnsPelayanan' => ['required', 'in:1,2'],
            'rujukan' => ['sometimes', 'array'],
            'rujukan.noRujukan' => ['nullable', 'string', 'max:100'],
            'poli.tujuan' => ['required', 'string', 'max:20'],
            'user' => ['sometimes', 'string', 'max:100'],
        ]);
        $this->activeParticipant($this->participant($sep['noKartu']));
        $number = data_get($sep, 'rujukan.noRujukan');
        if ($number) {
            $this->validateReferral($number, $sep['noKartu'], $sep['tglSep'], $sep['poli']['tujuan']);
            $rujukan = $this->referral($number);
            if (isset($sep['rujukan']['tglRujukan']) && $sep['rujukan']['tglRujukan'] !== $rujukan['tglKunjungan']) {
                $this->fail('Tanggal rujukan tidak sesuai dengan data rujukan.', 422);
            }
        }
    }

    private function validateReferral(string $number, string $card, string $date, string $poli): void
    {
        $rujukan = $this->referral($number);
        if ($rujukan['peserta']['noKartu'] !== $card) {
            $this->fail('Rujukan tidak sesuai dengan nomor kartu peserta.', 422);
        }
        if ($date < $rujukan['tglKunjungan'] || $date > $rujukan['tglBerlaku'] || today()->toDateString() > $rujukan['tglBerlaku']) {
            $this->fail('Rujukan tidak berlaku pada tanggal pelayanan.', 422);
        }
        if ($rujukan['poliRujukan']['kode'] !== $poli) {
            $this->fail('Poli tujuan tidak sesuai dengan rujukan.', 422);
        }
    }

    private function allocationScope(array $payload): string
    {
        return $payload['tanggalperiksa'].'|'.$payload['kodepoli'].'|'.$payload['kodedokter'];
    }

    private function participant(string $number, string $type = '1'): array
    {
        $index = array_search($number, $type === '2' ? ['3201010101010001', '3201010101010002'] : ['0001234567890', '0001234567891'], true);
        if ($index === false) {
            $this->fail('Peserta simulasi tidak ditemukan.', 201);
        }

        return [
            'noKartu' => ['0001234567890', '0001234567891'][$index],
            'nik' => ['3201010101010001', '3201010101010002'][$index],
            'nama' => $index === 0 ? 'PASIEN SIMULASI KIRANA' : 'PASIEN SIMULASI NONAKTIF',
            'tglLahir' => '2001-01-01',
            'sex' => 'P',
            'statusPeserta' => ['kode' => (string) $index, 'keterangan' => $index === 0 ? 'AKTIF' : 'TIDAK AKTIF'],
            'hakKelas' => ['kode' => '3', 'keterangan' => 'KELAS III'],
            'jenisPeserta' => ['kode' => '13', 'keterangan' => 'PESERTA SIMULASI'],
            'provUmum' => ['kdProvider' => 'SIM-001', 'nmProvider' => 'FKTP SIMULASI KIRANA'],
            'mr' => ['noMR' => 'SIM-0001', 'noTelepon' => '080000000001'],
        ];
    }

    private function fixtureDate(): Carbon
    {
        $userId = $this->userId(request());
        $date = DB::transaction(function () use ($userId) {
            DB::table('users')->where('id', $userId)->update(['id' => $userId]);
            $record = DB::table('simulation_records')->where('user_id', $userId)
                ->where('kind', 'fixture')->where('external_id', 'referral-date')->first();
            if ($record) {
                return $this->payload($record)['date'];
            }
            $date = today()->toDateString();
            $this->store($userId, 'fixture', 'referral-date', $this->hash(['date' => $date]), ['date' => $date]);

            return $date;
        }, 3);

        return Carbon::parse($date, config('app.timezone'));
    }

    private function referral(string $number): array
    {
        if (!in_array($number, ['RJK-SIM-001', 'RJK-SIM-002', 'RJK-SIM-003'], true)) {
            $this->fail('Rujukan simulasi tidak ditemukan.', 201);
        }
        $anchor = $this->fixtureDate();
        $date = $number === 'RJK-SIM-002' ? $anchor->subDays(91) : $anchor;

        return [
            'noKunjungan' => $number,
            'tglKunjungan' => $date->toDateString(),
            'tglBerlaku' => $date->copy()->addDays(90)->toDateString(),
            'diagnosa' => ['kode' => 'J06', 'nama' => 'Infeksi saluran pernapasan atas akut'],
            'poliRujukan' => ['kode' => 'INT', 'nama' => 'PENYAKIT DALAM'],
            'provPerujuk' => ['kode' => 'SIM-001', 'nama' => 'FKTP SIMULASI KIRANA'],
            'peserta' => $this->participant($number === 'RJK-SIM-003' ? '0001234567891' : '0001234567890'),
        ];
    }

    private function activeParticipant(array $peserta): void
    {
        if ($peserta['statusPeserta']['kode'] !== '0') {
            $this->fail('Status peserta tidak aktif.', 422);
        }
    }

    private function userId(Request $request): int
    {
        if (!$request->user()) {
            $this->fail('Autentikasi klien diperlukan untuk simulasi.', 401);
        }

        return (int) $request->user()->getAuthIdentifier();
    }

    private function locked(Request $request, Closure $callback): JsonResponse
    {
        $userId = $this->userId($request);

        return DB::transaction(function () use ($userId, $callback) {
            // A no-op write locks this client before reads, including SQLite where FOR UPDATE is ignored.
            DB::table('users')->where('id', $userId)->update(['id' => $userId]);

            return $callback($userId);
        }, 3);
    }

    private function record(int $userId, string $kind, string $id): object
    {
        $record = DB::table('simulation_records')->where('user_id', $userId)->where('kind', $kind)->where('external_id', $id)->first();
        if (!$record) {
            $this->fail('Data simulasi tidak ditemukan untuk klien ini.', 404);
        }

        return $record;
    }

    private function payload(object $record): array
    {
        return json_decode($record->payload, true, 512, JSON_THROW_ON_ERROR);
    }

    private function store(int $userId, string $kind, string $id, string $hash, array $payload, ?string $requestId = null): void
    {
        DB::table('simulation_records')->insert([
            'user_id' => $userId, 'kind' => $kind, 'external_id' => $id,
            'request_id' => $requestId, 'request_hash' => $hash,
            'allocation_scope' => $kind === 'antrol' ? $this->allocationScope($payload) : null,
            'payload' => json_encode($payload, JSON_THROW_ON_ERROR),
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function save(int $id, array $payload): void
    {
        DB::table('simulation_records')->where('id', $id)->update([
            'payload' => json_encode($payload, JSON_THROW_ON_ERROR), 'updated_at' => now(),
        ]);
    }

    private function active(array $payload): void
    {
        if ($payload['status'] === 'BATAL') {
            $this->fail('Data sudah dibatalkan dan tidak dapat diubah.', 409);
        }
    }

    private function sameRequest(string $saved, string $incoming): void
    {
        if ($saved !== $incoming) {
            $this->fail('ID permintaan sudah digunakan dengan payload berbeda.', 409);
        }
    }

    private function hash(array $payload): string
    {
        $sort = function (array $value) use (&$sort): array {
            if (!array_is_list($value)) {
                ksort($value);
            }
            foreach ($value as &$item) {
                if (is_array($item)) {
                    $item = $sort($item);
                }
            }

            return $value;
        };

        return hash('sha256', json_encode($sort($payload), JSON_THROW_ON_ERROR));
    }

    private function validate(array $payload, array $rules): array
    {
        $validator = Validator::make($payload, $rules);
        if ($validator->fails()) {
            $this->fail($validator->errors()->first(), 422);
        }

        return $validator->validated();
    }

    private function fail(string $message, int $code): never
    {
        throw new HttpResponseException($this->reply(null, $code, $message));
    }

    private function reply(?array $payload, int $code = 200, string $message = 'Sukses'): JsonResponse
    {
        return response()->json([
            'metaData' => ['code' => (string) $code, 'message' => $message],
            'response' => $payload,
        ], $code, ['X-Gateway-Mode' => 'mock-simulation']);
    }
}
