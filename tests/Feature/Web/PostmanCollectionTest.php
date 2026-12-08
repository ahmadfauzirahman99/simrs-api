<?php

namespace Tests\Feature\Web;

use App\Support\PostmanCollectionBuilder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class PostmanCollectionTest extends TestCase
{
    public function test_every_exported_request_matches_a_non_fallback_backend_route(): void
    {
        $requests = $this->requests();
        $this->assertNotEmpty($requests);
        foreach ($requests as $request) {
            $url = str_replace('{{base_url}}', 'http://localhost', $request['url']);
            $route = Route::getRoutes()->match(Request::create($url, $request['method']));
            $this->assertFalse($route->isFallback, $request['method'] . ' ' . $url);
            $this->assertContains($request['method'], $route->methods());
            $this->assertContains(['key' => 'X-Mock-Mode', 'value' => '{{mock_mode}}'], $request['header']);
        }
    }

    public function test_examples_use_backend_query_contract_and_nested_json(): void
    {
        $requests = $this->requests();
        $find = function (string $method, string $path) use ($requests): array {
            foreach ($requests as $request) {
                if ($request['method'] === $method && strtok($request['url'], '?') === '{{base_url}}' . $path) {
                    return $request;
                }
            }
            $this->fail('Missing example: ' . $method . ' ' . $path);
        };
        $sep = $find('GET', '/api/v1/bpjs/sep');
        parse_str(parse_url($sep['url'], PHP_URL_QUERY), $query);
        $this->assertSame(['no_sep' => '0301R0110326V000001'], $query);
        foreach (['poli' => 'int', 'diagnosa' => 'k30', 'faskes' => 'rsud', 'prosedur' => 'operasi'] as $path => $keyword) {
            $request = $find('GET', '/api/v1/bpjs/referensi/' . $path);
            parse_str(parse_url($request['url'], PHP_URL_QUERY), $query);
            $this->assertSame($keyword, $query['keyword']);
        }
        $insert = json_decode($find('POST', '/api/v1/bpjs/sep')['body']['raw'], true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('0001234567890', $insert['request']['t_sep']['noKartu']);
        $this->assertSame('3', $insert['request']['t_sep']['klsRawat']['klsRawatHak']);
        $control = json_decode($find('POST', '/api/v1/bpjs/surat-kontrol/insert')['body']['raw'], true, flags: JSON_THROW_ON_ERROR);
        $this->assertArrayNotHasKey('ui', $control);
        $this->assertArrayNotHasKey('formPRB', $control['request']);
        $encounter = json_decode($find('POST', '/api/v1/satu-sehat/encounter/send')['body']['raw'], true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('RAJAL', $encounter['consultation_method']);
        $this->assertSame('100000030009', $encounter['patient_satu_sehat']);
        $find('GET', '/api/v1/satu-sehat/token');
        foreach (['condition', 'observation', 'procedure', 'service-request'] as $resource) {
            $find('POST', '/api/v1/satu-sehat/' . $resource . '/send');
        }
    }

    public function test_download_and_static_file_match_generator_without_credentials(): void
    {
        $generated = PostmanCollectionBuilder::build();
        $static = json_decode(file_get_contents(public_path('downloads/simrs-gateway-bpjs-postman-collection.json')), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame($generated, $static);
        $response = $this->get('/downloads/postman-collection');
        $response->assertOk()->assertHeader('Content-Disposition', 'attachment; filename="simrs-gateway-bpjs-postman-collection.json"');
        $this->assertSame(PostmanCollectionBuilder::build(baseUrl: url('/')), $response->json());
        $this->assertSame([
            ['key' => 'base_url', 'value' => 'http://127.0.0.1:8000', 'type' => 'string'],
            ['key' => 'api_key', 'value' => 'MASUKKAN_API_KEY_DARI_PORTAL_KLIEN', 'type' => 'string'],
            ['key' => 'mock_mode', 'value' => 'true', 'type' => 'string'],
        ], $generated['variable']);
        $this->assertSame('{{api_key}}', $generated['auth']['bearer'][0]['value']);
        foreach ($this->requests() as $request) {
            $this->assertNotContains('Authorization', array_column($request['header'], 'key'));
        }
    }

    private function requests(): array
    {
        return array_merge(...array_map(fn (array $group) => array_column($group['item'], 'request'), PostmanCollectionBuilder::build()['item']));
    }
}
