<?php

namespace App\Support;

use App\Support\Bpjs\BpjsTesterCatalog;
use App\Support\SatuSehat\SatuSehatTesterCatalog;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class PostmanCollectionBuilder
{
    public static function build(string $baseUrl = 'http://127.0.0.1:8000'): array
    {
        $folders = [];
        foreach ([new BpjsTesterCatalog(), new SatuSehatTesterCatalog()] as $catalog) {
            foreach ($catalog->groups() as $group) {
                $items = [];
                foreach ($group['items'] as $endpoint) {
                    $path = $endpoint['path'];
                    $query = [];
                    foreach ($endpoint['fields'] ?? [] as $field) {
                        $placeholder = '{' . $field['key'] . '}';
                        if (str_contains($path, $placeholder)) {
                            $path = str_replace($placeholder, rawurlencode((string) $field['value']), $path);
                        } else {
                            $query[$field['key']] = $field['value'] ?? '';
                        }
                    }
                    try {
                        $route = Route::getRoutes()->match(Request::create($path, $endpoint['method']));
                    } catch (NotFoundHttpException | MethodNotAllowedHttpException) {
                        continue;
                    }
                    if ($route->isFallback) {
                        continue;
                    }
                    $url = '{{base_url}}' . $path;
                    if ($query !== []) {
                        $url .= '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
                    }
                    $request = [
                        'method' => $endpoint['method'],
                        'header' => [
                            ['key' => 'Accept', 'value' => 'application/json'],
                            ['key' => 'X-Mock-Mode', 'value' => '{{mock_mode}}'],
                        ],
                        'url' => $url,
                        'description' => $endpoint['description'],
                    ];
                    if ($endpoint['mode'] === 'form') {
                        $values = [];
                        foreach ($endpoint['formFields'] as $field) {
                            Arr::set($values, $field['path'], $field['value'] ?? '');
                        }
                        $payload = [];
                        foreach ($endpoint['formFields'] as $field) {
                            if (str_starts_with($field['path'], 'ui.')) {
                                continue;
                            }
                            if (isset($field['showWhen']) && (string) Arr::get($values, $field['showWhen']['path']) !== (string) $field['showWhen']['equals']) {
                                continue;
                            }
                            $value = $field['value'] ?? '';
                            if ($field['type'] === 'number' && is_numeric($value)) {
                                $value = $value + 0;
                            }
                            Arr::set($payload, $field['path'], $value);
                        }
                        $request['body'] = ['mode' => 'raw', 'raw' => json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), 'options' => ['raw' => ['language' => 'json']]];
                    } elseif ($endpoint['mode'] === 'json') {
                        $request['body'] = ['mode' => 'raw', 'raw' => $endpoint['jsonTemplate'], 'options' => ['raw' => ['language' => 'json']]];
                    }
                    if (isset($request['body'])) {
                        $request['header'][] = ['key' => 'Content-Type', 'value' => 'application/json'];
                    }
                    $items[] = ['name' => $endpoint['title'], 'request' => $request];
                }
                if ($items !== []) {
                    $folders[] = ['name' => ($catalog instanceof SatuSehatTesterCatalog ? 'SATUSEHAT / ' : 'BPJS / ') . $group['label'], 'item' => $items];
                }
            }
        }

        return [
            'info' => [
                '_postman_id' => 'simrs-gateway-backend',
                'name' => 'SIMRS Gateway - Endpoint Backend Tersedia',
                'description' => "Subset contoh katalog yang cocok dengan method dan path router backend. Bukan seluruh 209 item simulator BPJS dan bukan seluruh layanan Trustmark. SATUSEHAT disertakan hanya untuk contoh katalog yang memiliki rute backend. Contoh memerlukan data dan konfigurasi integrasi yang sesuai; kecocokan rute bukan verifikasi layanan live.\n\nIsi api_key dengan API key dari Portal Klien, bukan token bertanda bintang/masked. Rahasia BPJS dan SATUSEHAT dikonfigurasi di server, tidak dikirim melalui koleksi. mock_mode default true dikirim melalui X-Mock-Mode untuk simulasi BPJS; gunakan false untuk layanan live yang sudah dikonfigurasi. SATUSEHAT tidak memakai mode mock ini dan tetap memerlukan konfigurasi serta data uji yang sesuai. Atur delay Collection Runner minimal 600 ms antar-request. Jika menerima HTTP 429, tunggu sesuai header Retry-After sebelum mencoba lagi. Jangan retry token invalid secara otomatis.",
                'schema' => 'https://schema.getpostman.com/json/collection/v2.1.0/collection.json',
            ],
            'variable' => [
                ['key' => 'base_url', 'value' => rtrim($baseUrl, '/'), 'type' => 'string'],
                ['key' => 'api_key', 'value' => 'MASUKKAN_API_KEY_DARI_PORTAL_KLIEN', 'type' => 'string'],
                ['key' => 'mock_mode', 'value' => 'true', 'type' => 'string'],
            ],
            'auth' => ['type' => 'bearer', 'bearer' => [['key' => 'token', 'value' => '{{api_key}}', 'type' => 'string']]],
            'item' => $folders,
        ];
    }

    public static function writeStaticFile(): void
    {
        $dir = public_path('downloads');
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        file_put_contents($dir . '/simrs-gateway-bpjs-postman-collection.json', json_encode(self::build(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }
}
