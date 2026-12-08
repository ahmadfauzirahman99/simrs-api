<?php

namespace App\Support;

class SystemVersion
{
    public const CURRENT_VERSION = 'v3.3.0';
    public const RELEASE_DATE = '8 Desember 2026';
    public const RELEASE_NAME = 'Token Sekali Tampil, Pesan Limit Jelas & Landing Baru';

    /**
     * Riwayat rilis & changelog sistem SIMRS Gateway
     */
    public static function releases(): array
    {
        return [
            [
                'version' => 'v3.3.0',
                'date' => '8 Desember 2026',
                'title' => 'Token Sekali Tampil, Pesan Limit Jelas & Landing Baru',
                'badge' => 'Versi Aktif',
                'badge_color' => 'emerald',
                'highlights' => [
                    'API key lengkap hanya tampil sekali setelah dibuat. Token tersamarkan di Portal Klien tidak bisa disalin lagi sebagai kredensial.',
                    'Respons 401 menjelaskan cara mendapatkan API key, cara memasangnya di Postman, dan contoh curl.',
                    'Respons 429 membedakan rate_limit_exceeded (120/menit), daily_quota_exceeded (reset 00:00 WIB), dan invalid_api_key_attempts, lengkap dengan header Retry-After.',
                    'Koleksi Postman dibuat dari rute backend yang benar-benar ada: 30 request (24 BPJS VClaim, 6 SATUSEHAT) dengan variabel base_url, api_key, dan mock_mode.',
                    'Landing page ditulis ulang: contoh request dan respons asli mode simulasi, klaim regulasi tanpa bukti dihapus, navbar responsif, dan font Satoshi dimuat dari server sendiri.',
                ],
            ],
            [
                'version' => 'v3.2.0',
                'date' => '31 Oktober 2026',
                'title' => 'Auto-Mock Postman & Fix Timezone WIB',
                'badge' => 'Simulator',
                'badge_color' => 'slate',
                'highlights' => [
                    'Fitur Auto-Mock Postman: request ke endpoint backend yang tersedia otomatis merespons data simulasi (HTTP 200) walau kredensial BPJS belum diisi.',
                    'Dukungan header X-Mock-Mode: true di Postman Collection untuk beralih antara live bridging dan simulasi instan.',
                    'Pembaruan zona waktu global ke Asia/Jakarta (WIB) pada database, Docker container, dan dashboard admin.',
                    'Migrasi penyesuaian otomatis untuk 278+ rekaman log lawas dari UTC ke WIB.',
                ],
            ],
            [
                'version' => 'v3.1.0',
                'date' => '30 Oktober 2026',
                'title' => 'Transisi Open Source MIT & Dukungan Saweria',
                'badge' => 'Open Source',
                'badge_color' => 'blue',
                'highlights' => [
                    'Transisi lisensi resmi ke MIT License (100% Free & Open Source).',
                    'Integrasi portal donasi komunitas pengembang melalui Saweria.',
                    'Penyediaan link download langsung Source Code (.ZIP) dan Postman Collection endpoint backend tanpa registrasi.',
                    'Pembaruan dokumentasi README dengan visual badge, diagram alur data, dan panduan APM.',
                ],
            ],
            [
                'version' => 'v3.0.0',
                'date' => '25 Oktober 2026',
                'title' => 'Modul APM Kiosk, Display TV & Antrean BPJS',
                'badge' => 'Mayor Release',
                'badge_color' => 'purple',
                'highlights' => [
                    'Layar Sentuh Anjungan Pendaftaran Mandiri (APM Kiosk) lobby RS untuk check-in Mobile JKN & registrasi mandiri.',
                    'Display TV Antrean Poli dengan pemanggilan suara otomatis (Text-to-Speech) bebas lag.',
                    'Layar Panggil Pasien Dokter & Perawat per poliklinik.',
                    'Generator SEP & pencetakan lembar eligibilitas peserta VClaim.',
                    'Sinkronisasi otomatis Task ID 1 sampai 7 BPJS Antrol via background command.',
                ],
            ],
            [
                'version' => 'v2.5.0',
                'date' => '15 Oktober 2026',
                'title' => 'SATUSEHAT FHIR R4 Bundle Submissions',
                'badge' => 'Regulasi Kemenkes',
                'badge_color' => 'amber',
                'highlights' => [
                    'Manajemen token OAuth2 SATUSEHAT otomatis dengan auto-refresh sebelum kedaluwarsa.',
                    'Pengiriman resource FHIR Encounter, Condition, Observation, Procedure, dan ServiceRequest.',
                    'Dukungan billing & klaim integrasi: ChargeItem, Invoice, dan Coverage.',
                ],
            ],
            [
                'version' => 'v2.0.0',
                'date' => '01 Oktober 2026',
                'title' => 'Studio Testing Web & 209 Endpoint Simulator',
                'badge' => 'Studio UI',
                'badge_color' => 'slate',
                'highlights' => [
                    'Peluncuran Web Studio Tester interaktif dengan 209 item katalog simulator BPJS tanpa pasien riil.',
                    'Mesin enkripsi HMAC-SHA256 timestamp signature & dekripsi LZ-string otomatis.',
                    'Audit trail dan telemetri request latensi di dashboard administrator.',
                ],
            ],
        ];
    }
}
