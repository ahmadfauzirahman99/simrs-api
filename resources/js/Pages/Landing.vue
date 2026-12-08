<script setup>
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

const props = defineProps({
    user: {
        type: Object,
        default: null,
    },
    currentVersion: {
        type: String,
        default: 'v3.2.0',
    },
    releaseName: {
        type: String,
        default: '',
    },
    releases: {
        type: Array,
        default: () => [],
    },
});

const page = usePage();
const settings = computed(() => page.props.site_settings ?? {});

const activeCodeTab = ref('php');
const isMobileMenuOpen = ref(false);

const navLinks = [
    { label: 'Beranda', href: '#', icon: 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6' },
    { label: 'Arsitektur', href: '#arsitektur', icon: 'M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10' },
    { label: 'Katalog API', href: '#katalog', icon: 'M4 6h16M4 10h16M4 14h16M4 18h16' },
    { label: 'Integrasi', href: '#kode', icon: 'M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4' },
    { label: 'Open Source', href: '#open-source', icon: 'M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z' },
    { label: 'APM', href: '#apm', icon: 'M9 17v-2m3 2v-4m3 4v-6M5 21h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v14a2 2 0 002 2z' },
    { label: 'Versi & Rilis', href: '#versi', icon: 'M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15' },
    { label: 'FAQ', href: '#faq', icon: 'M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z' },
];

const closeMobileMenu = () => {
    isMobileMenuOpen.value = false;
};

const githubIconPath = 'M12 2C6.477 2 2 6.484 2 12.017c0 4.425 2.865 8.18 6.839 9.504.5.092.682-.217.682-.483 0-.237-.008-.868-.013-1.703-2.782.605-3.369-1.343-3.369-1.343-.454-1.158-1.11-1.466-1.11-1.466-.908-.62.069-.608.069-.608 1.003.07 1.53 1.032 1.53 1.032.892 1.53 2.341 1.088 2.91.832.092-.647.35-1.088.636-1.338-2.22-.253-4.555-1.113-4.555-4.951 0-1.093.39-1.988 1.029-2.688-.103-.253-.446-1.272.098-2.65 0 0 .84-.27 2.75 1.026A9.564 9.564 0 0112 6.844c.85.004 1.705.115 2.504.337 1.909-1.296 2.747-1.027 2.747-1.027.546 1.379.202 2.398.1 2.651.64.7 1.028 1.595 1.028 2.688 0 3.848-2.339 4.695-4.566 4.943.359.309.678.92.678 1.855 0 1.338-.012 2.419-.012 2.747 0 .268.18.58.688.482A10.019 10.019 0 0022 12.017C22 6.484 17.522 2 12 2z';
const telegramIconPath = 'M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm4.64 6.8c-.15 1.58-.8 5.42-1.13 7.19-.14.75-.42 1-.68 1.03-.58.05-1.02-.38-1.58-.75-.88-.58-1.38-.94-2.23-1.5-.99-.65-.35-1.01.22-1.59.15-.15 2.71-2.48 2.76-2.69a.2.2 0 00-.05-.18c-.06-.05-.14-.03-.21-.02-.09.02-1.49.95-4.22 2.79-.4.27-.76.41-1.08.4-.36-.01-1.04-.2-1.55-.37-.63-.2-1.12-.31-1.08-.66.02-.18.27-.36.74-.55 2.92-1.27 4.86-2.11 5.83-2.51 2.78-1.16 3.35-1.36 3.73-1.36.08 0 .27.02.39.12.1.08.13.19.14.27-.01.06.01.24 0 .38z';

const saweriaUrl = 'https://saweria.co/fauzirahman05';
const githubRepoUrl = 'https://github.com/ahmadfauzirahman99/simrs-api';
const githubTagsUrl = `${githubRepoUrl}/tags`;
const githubZipUrl = `${githubRepoUrl}/archive/refs/heads/feat/client-portal-dan-deploy.zip`;
const postmanCollectionUrl = '/downloads/postman-collection';

const telegramHandle = computed(() => (settings.value.telegram_contact || 'FauziRahman95').replace('@', ''));
const telegramUrl = (text) => `https://t.me/${telegramHandle.value}?text=${encodeURIComponent(text)}`;
const telegramGeneralUrl = computed(() => telegramUrl(`Halo mas @${telegramHandle.value}, saya pengguna SIMRS Gateway open-source, ingin konsultasi/tanya seputar implementasi.`));
const telegramConsultUrl = computed(() => telegramUrl(`Halo mas @${telegramHandle.value}, rumah sakit kami membutuhkan jasa setup on-premise & asistensi bridging SIMRS Gateway. Mohon info ketersediaan dan prosedurnya.`));
const telegramApmUrl = computed(() => telegramUrl(`Halo mas @${telegramHandle.value}, rumah sakit kami tertarik menjadi RS uji coba APM (Anjungan Pendaftaran Mandiri). Mohon info jadwal dan syaratnya.`));

// Contoh hero diambil dari respons mode simulasi yang benar-benar dikirim gateway (BpjsTesterCatalog: peserta).
const gatewayOrigin = typeof window === 'undefined' ? '' : window.location.origin;
const heroRequest = `GET ${gatewayOrigin}/api/v1/bpjs/peserta
    ?nomor=0001234567890&tipe=1
Authorization: Bearer <API_KEY>
X-Mock-Mode: true`;
const heroResponse = `{
  "metaData": { "code": "200", "message": "OK" },
  "response": {
    "peserta": {
      "nama": "TRI M",
      "noKartu": "0011336526592",
      "statusPeserta": { "keterangan": "AKTIF", "kode": "0" },
      "hakKelas": { "keterangan": "KELAS I", "kode": "1" },
      "jenisPeserta": { "keterangan": "PEGAWAI SWASTA" }
    }
  }
}`;

const flowSteps = [
    {
        title: 'SIMRS Anda',
        carries: 'Mengirim JSON biasa',
        body: 'Request REST standar berisi nomor kartu, NIK, atau nomor SEP. Header cukup Authorization: Bearer dengan API key klien.',
        icon: 'M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z',
    },
    {
        title: 'SIMRS Gateway',
        carries: 'Di server intranet RS',
        body: 'Menghitung X-signature HMAC-SHA256 dari cons-id dan timestamp, memasang user_key, lalu meneruskan request ke BPJS.',
        icon: 'M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z',
        featured: true,
    },
    {
        title: 'BPJS Kesehatan',
        carries: 'Kembali sebagai JSON siap pakai',
        body: 'Respons BPJS terenkripsi AES-256-CBC dan terkompresi LZ-string. Gateway membuka keduanya sebelum mengembalikannya ke SIMRS.',
        icon: 'M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4',
    },
];

const activeApmTab = ref('checkin'); // 'checkin' | 'daftar'

const apmCheckInSteps = [
    {
        title: 'Pasien Sentuh Menu "Check-In Kode Booking"',
        body: 'Pasien yang sudah mendaftar via Mobile JKN atau web faskes langsung mendatangi anjungan kiosk di lobi tanpa antre di loket admisi.',
    },
    {
        title: 'Scan QR Code atau Ketik Kode Booking (Huruf & Angka)',
        body: 'Dekatkan layar HP pasien ke barcode scanner kiosk atau masukkan kode booking (misal: JKN261001) melalui keypad layar sentuh.',
    },
    {
        title: 'Validasi & Otomatis Kirim Task ID 3 ke BPJS Antrol',
        body: 'Gateway memvalidasi jadwal hari ini dan mencatat Task ID 3 (waktu pasien tiba di RS & siap menuju poli) ke server BPJS Antrean Online.',
    },
    {
        title: 'Karcis Antrean Poli & SEP Tercetak Otomatis',
        body: 'Printer thermal kiosk mencetak karcis antrean poli dan SEP VClaim. Pasien langsung menuju ruang tunggu poliklinik.',
    },
];

const apmDaftarSteps = [
    {
        title: 'Pasien Sentuh Menu "Daftar Mandiri BPJS"',
        body: 'Untuk pasien rujukan baru atau pasien kontrol yang belum memiliki kode booking online sebelumnya (pasien datang langsung / go-show).',
    },
    {
        title: 'Ketik NIK KTP (16 Digit) atau No Kartu BPJS',
        body: 'Pasien memasukkan NIK atau nomor kartu BPJS via keypad layar sentuh, atau menempelkan KTP elektronik pada reader.',
    },
    {
        title: 'Cek Eligibilitas Rujukan & Surat Kontrol Aktif',
        body: 'Sistem mengecek status keaktifan BPJS, riwayat rujukan FKTP aktif, dan surat kontrol (Sukon) secara instan lewat bridging VClaim 2.0.',
    },
    {
        title: 'Pilih Poliklinik & Dokter Jaga Hari Ini',
        body: 'Pasien memilih dokter spesialis dan jam praktik yang tersedia kuotanya hari ini, lalu mesin menerbitkan nomor antrean poli.',
    },
];

const apmSteps = computed(() => activeApmTab.value === 'checkin' ? apmCheckInSteps : apmDaftarSteps);

// Satu-satunya animasi halaman: karcis keluar dari printer kios saat bagian APM terlihat.
const apmSection = ref(null);
const apmPrinted = ref(false);
let apmObserver = null;

onMounted(() => {
    if (!('IntersectionObserver' in window)) {
        apmPrinted.value = true;
        return;
    }
    apmObserver = new IntersectionObserver((entries) => {
        if (entries.some((entry) => entry.isIntersecting)) {
            apmPrinted.value = true;
            apmObserver?.disconnect();
        }
    }, { threshold: 0.35 });
    if (apmSection.value) apmObserver.observe(apmSection.value);
});

onBeforeUnmount(() => apmObserver?.disconnect());

const codeTabs = [
    { id: 'php', label: 'PHP' },
    { id: 'curl', label: 'cURL' },
    { id: 'js', label: 'JavaScript' },
    { id: 'python', label: 'Python' },
];

const codeSnippets = {
    php: `// Laravel HTTP Client
$response = Http::withToken(env('GATEWAY_API_KEY'))
    ->get('http://gateway-rs.lan/api/v1/bpjs/peserta', [
        'nomor' => '0001234567890',
        'tipe'  => '1', // 1: No Kartu BPJS, 2: NIK
    ]);

$peserta = $response->json('response.peserta');`,

    curl: `curl "http://gateway-rs.lan/api/v1/bpjs/peserta?nomor=0001234567890&tipe=1" \\
  -H "Accept: application/json" \\
  -H "Authorization: Bearer $GATEWAY_API_KEY"`,

    js: `const res = await fetch(
  'http://gateway-rs.lan/api/v1/bpjs/peserta?nomor=0001234567890&tipe=1',
  { headers: { Authorization: \`Bearer \${process.env.GATEWAY_API_KEY}\` } },
);

const { response } = await res.json();
console.log(response.peserta.nama);`,

    python: `import os
import requests

res = requests.get(
    'http://gateway-rs.lan/api/v1/bpjs/peserta',
    params={'nomor': '0001234567890', 'tipe': '1'},
    headers={'Authorization': f"Bearer {os.environ['GATEWAY_API_KEY']}"},
)
peserta = res.json()['response']['peserta']`,
};

const moduleList = [
    { id: 'vclaim', name: 'VClaim v3.0', count: 110, use: 'Rawat jalan dan rawat inap', highlights: ['Penerbitan & update SEP', 'Rujukan online FKTP & antar RS', 'Surat kontrol & SPRI DPJP', 'Monitoring klaim & riwayat pelayanan', 'Referensi poli, faskes & diagnosa ICD-10'] },
    { id: 'pcare', name: 'PCare', count: 51, use: 'Faskes 1 dan klinik pratama', highlights: ['Pendaftaran kunjungan faskes primer', 'Input diagnosa & tindakan', 'Rujukan vertikal/horizontal', 'Obat FKTP & pemeriksaan lab'] },
    { id: 'antreanrs', name: 'Antrean RS', count: 18, use: 'Mobile JKN', highlights: ['Sinkronisasi jadwal dokter poli', 'Tiket antrean online', 'Check-in kode booking', 'Pembatalan antrean', 'Monitoring kuota & estimasi pelayanan'] },
    { id: 'apotek', name: 'Apotek BPJS', count: 18, use: 'Farmasi dan obat kronis', highlights: ['Resep elektronik', 'Obat kronis / Program Rujuk Balik (PRB)', 'Master DPHO BPJS', 'Obat kemoterapi & khusus'] },
    { id: 'aplicares', name: 'Aplicares', count: 5, use: 'Ketersediaan tempat tidur', highlights: ['Update kapasitas tempat tidur', 'Kamar ICU, isolasi & rawat inap', 'Kelas perawatan BPJS'] },
    { id: 'antreanfktp', name: 'Antrean FKTP', count: 5, use: 'Klinik dan puskesmas', highlights: ['Ambil antrean FKTP', 'Nomor antrean poli ke Mobile JKN'] },
    { id: 'icare', name: 'i-Care JKN', count: 2, use: 'Riwayat pelayanan', highlights: ['Riwayat pelayanan pasien 1 tahun', 'Rekam medis antar-faskes'] },
];

const openSourceIncludes = [
    'Source code lengkap (Laravel 12 + Vue 3)',
    'Web Studio dengan 209 item katalog simulator BPJS',
    'Tanpa biaya lisensi dan tanpa batas jumlah pasien',
    'Bebas dimodifikasi untuk SIMRS lokal',
];

const faqs = [
    {
        q: 'Apakah SIMRS Gateway benar-benar gratis dan open source?',
        a: 'Ya. Kode sumber (Laravel 12 + Vue 3) berlisensi MIT. Anda boleh mengunduh, memodifikasi, dan memasangnya di server intranet rumah sakit tanpa biaya lisensi bulanan atau royalti per pasien.',
    },
    {
        q: 'Bagaimana proyek ini bertahan kalau kodenya gratis?',
        a: 'Pengembangan inti didanai donasi komunitas lewat Saweria (saweria.co/fauzirahman05). Pemasukan profesional datang dari jasa opsional: instalasi on-site, kustomisasi bridging SIMRS lama, dan pendampingan UAT BPJS cabang.',
    },
    {
        q: 'Di mana data pasien diproses?',
        a: 'Kalau dipasang on-premise, di server rumah sakit Anda sendiri. Request dari SIMRS diteruskan gateway langsung ke BPJS Kesehatan atau SATUSEHAT tanpa melewati server pihak ketiga. Server demo publik di situs ini hanya untuk mencoba, jangan kirim data pasien sungguhan ke sana.',
    },
    {
        q: 'Bagaimana gateway menangani signature dan enkripsi BPJS?',
        a: 'Gateway menghitung X-signature HMAC-SHA256 dari cons-id dan timestamp di setiap request. Respons BPJS yang terenkripsi AES-256-CBC dan terkompresi LZ-string dibuka otomatis, sehingga SIMRS hanya mengirim dan menerima JSON biasa.',
    },
    {
        q: 'Apakah bisa dipakai untuk persiapan UAT BPJS cabang?',
        a: 'Bisa untuk latihan. Web Studio menyediakan 209 item katalog dengan contoh respons simulasi. Koleksi Postman terpisah hanya memuat 30 request yang memiliki rute backend. Respons simulasi bukan bukti kelulusan UAT atau dukungan live seluruh API Trustmark.',
    },
];

const latestRelease = computed(() => props.releases[0] ?? null);
const olderReleases = computed(() => props.releases.slice(1));
</script>

<template>
    <!-- Meta description, keywords & Open Graph ada di app.blade.php (sekali untuk seluruh situs). -->
    <Head title="SIMRS Gateway - Infrastruktur Bridging BPJS Kesehatan & SATUSEHAT" />

    <div class="min-h-screen bg-white text-slate-900 font-sans antialiased">
        <header class="sticky top-0 z-50 border-b border-slate-200 bg-white">
            <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8 gap-3 sm:gap-4 flex-nowrap">
                <Link href="/" class="flex min-h-11 items-center gap-2.5 sm:gap-3 shrink-0 group">
                    <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-teal-800 text-white group-hover:bg-teal-900 transition-colors shrink-0">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                        </svg>
                    </span>
                    <span class="flex items-center gap-1.5 sm:gap-2">
                        <span class="text-sm font-bold tracking-tight text-slate-900 whitespace-nowrap">SIMRS Gateway</span>
                        <span class="hidden min-[400px]:inline rounded bg-teal-50 px-1.5 py-0.5 text-[11px] font-bold tabular-nums text-teal-800 border border-teal-200 whitespace-nowrap">{{ currentVersion }}</span>
                    </span>
                </Link>

                <nav aria-label="Navigasi utama" class="hidden lg:flex items-center gap-0.5 xl:gap-1 text-xs xl:text-[13px] font-semibold text-slate-600 shrink-0">
                    <a
                        v-for="link in navLinks"
                        :key="link.label"
                        :href="link.href"
                        class="px-2 xl:px-2.5 py-1.5 rounded-lg text-slate-600 hover:text-teal-900 hover:bg-teal-50 transition-colors whitespace-nowrap"
                    >
                        {{ link.label }}
                    </a>
                </nav>

                <div class="flex items-center gap-2 sm:gap-2.5 shrink-0 flex-nowrap">
                    <a
                        :href="telegramGeneralUrl"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex h-11 min-w-11 lg:h-9 items-center justify-center gap-1.5 whitespace-nowrap rounded-lg border border-sky-200 bg-sky-50 px-3 text-xs font-bold text-sky-900 hover:bg-sky-100 transition-colors"
                        :aria-label="`Chat Telegram @${telegramHandle}`"
                    >
                        <svg class="h-4 w-4 fill-sky-600 shrink-0" viewBox="0 0 24 24" aria-hidden="true"><path :d="telegramIconPath" /></svg>
                        <span class="hidden xl:inline">@{{ telegramHandle }}</span>
                    </a>

                    <template v-if="user">
                        <Link
                            v-if="user.is_superadmin"
                            href="/admin/dashboard"
                            class="inline-flex h-11 lg:h-9 items-center whitespace-nowrap rounded-lg bg-slate-900 px-3.5 text-xs font-bold text-white hover:bg-slate-800 transition-colors"
                        >
                            <span class="hidden sm:inline">Admin Panel</span>
                            <span class="sm:hidden">Admin</span>
                        </Link>
                        <template v-else>
                            <Link
                                href="/client/dashboard"
                                class="hidden sm:inline-flex h-11 lg:h-9 items-center whitespace-nowrap rounded-lg border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition-colors"
                            >
                                Portal Klien
                            </Link>
                            <Link
                                href="/admin/bpjs-tester"
                                class="inline-flex h-11 lg:h-9 items-center whitespace-nowrap rounded-lg bg-teal-800 px-3.5 text-xs font-bold text-white hover:bg-teal-900 transition-colors"
                            >
                                Studio
                            </Link>
                        </template>
                    </template>

                    <template v-else>
                        <Link
                            href="/register"
                            class="hidden sm:inline-flex h-11 lg:h-9 items-center whitespace-nowrap rounded-lg border border-teal-300 bg-white px-3.5 text-xs font-bold text-teal-800 hover:bg-teal-50 transition-colors"
                        >
                            Daftar Klien
                        </Link>
                        <Link
                            href="/login"
                            class="inline-flex h-11 lg:h-9 items-center whitespace-nowrap rounded-lg bg-teal-800 px-3.5 text-xs font-bold text-white hover:bg-teal-900 transition-colors"
                        >
                            Masuk
                        </Link>
                    </template>

                    <button
                        type="button"
                        class="inline-flex lg:hidden items-center justify-center h-11 w-11 shrink-0 rounded-lg border border-slate-200 bg-white text-slate-700 hover:bg-slate-100 transition-colors"
                        :aria-expanded="isMobileMenuOpen"
                        aria-controls="menu-mobile"
                        :aria-label="isMobileMenuOpen ? 'Tutup menu' : 'Buka menu'"
                        @click="isMobileMenuOpen = !isMobileMenuOpen"
                    >
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path v-if="!isMobileMenuOpen" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                            <path v-else stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </div>

            <div
                v-if="isMobileMenuOpen"
                id="menu-mobile"
                class="lg:hidden border-t border-slate-200 bg-white px-4 py-4 space-y-4 max-h-[calc(100vh-4rem)] overflow-y-auto"
                @keydown.esc="closeMobileMenu"
            >
                <nav aria-label="Navigasi mobile" class="grid gap-1">
                    <a
                        v-for="link in navLinks"
                        :key="link.label"
                        :href="link.href"
                        class="flex min-h-11 items-center gap-3 rounded-lg px-3 text-sm font-semibold text-slate-700 hover:bg-teal-50 hover:text-teal-900 transition-colors"
                        @click="closeMobileMenu"
                    >
                        <svg class="h-4 w-4 text-slate-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" :d="link.icon" />
                        </svg>
                        {{ link.label }}
                    </a>
                </nav>

                <div class="grid gap-2 border-t border-slate-200 pt-4">
                    <template v-if="user">
                        <Link v-if="user.is_superadmin" href="/admin/dashboard" class="flex min-h-11 items-center justify-center rounded-lg bg-slate-900 px-4 text-sm font-bold text-white" @click="closeMobileMenu">
                            Masuk ke Dashboard Superadmin
                        </Link>
                        <template v-else>
                            <Link href="/client/dashboard" class="flex min-h-11 items-center justify-center rounded-lg border border-slate-300 px-4 text-sm font-bold text-slate-700 hover:bg-slate-50" @click="closeMobileMenu">
                                Portal Klien
                            </Link>
                            <Link href="/admin/bpjs-tester" class="flex min-h-11 items-center justify-center rounded-lg bg-teal-800 px-4 text-sm font-bold text-white hover:bg-teal-900" @click="closeMobileMenu">
                                Buka Studio
                            </Link>
                        </template>
                    </template>
                    <template v-else>
                        <Link href="/register" class="flex min-h-11 items-center justify-center rounded-lg border border-teal-300 px-4 text-sm font-bold text-teal-800 hover:bg-teal-50" @click="closeMobileMenu">
                            Daftar klien dan dapatkan API key
                        </Link>
                        <Link href="/login" class="flex min-h-11 items-center justify-center rounded-lg bg-teal-800 px-4 text-sm font-bold text-white hover:bg-teal-900" @click="closeMobileMenu">
                            Masuk
                        </Link>
                    </template>
                </div>
            </div>
        </header>

        <main>
            <!-- Hero -->
            <section class="border-b border-slate-200 py-14 lg:py-24">
                <div class="mx-auto grid max-w-7xl items-center gap-12 px-4 sm:px-6 lg:grid-cols-[1.05fr_0.95fr] lg:gap-16 lg:px-8">
                    <div class="min-w-0">
                        <h1 class="text-4xl font-bold leading-[1.08] tracking-[-0.03em] text-slate-950 text-balance sm:text-5xl lg:text-[3.4rem]">
                            Infrastruktur bridging BPJS Kesehatan siap pakai untuk rumah sakit.
                        </h1>
                        <p class="mt-6 max-w-[60ch] text-base leading-relaxed text-slate-600 sm:text-lg">
                            Gateway open source (MIT) yang dipasang di server rumah sakit Anda. SIMRS cukup mengirim JSON biasa. Gateway menghitung signature BPJS, membuka respons terenkripsi, lalu mengembalikan JSON siap pakai.
                        </p>

                        <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                            <Link
                                href="/login"
                                class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-teal-800 px-6 text-sm font-bold text-white hover:bg-teal-900 active:bg-teal-950 transition-colors"
                            >
                                Coba demo simulator
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                                </svg>
                            </Link>
                            <a
                                :href="githubRepoUrl"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl border border-slate-300 px-6 text-sm font-bold text-slate-800 hover:bg-slate-50 active:bg-slate-100 transition-colors"
                            >
                                <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path fill-rule="evenodd" clip-rule="evenodd" :d="githubIconPath" /></svg>
                                Lihat kode di GitHub
                            </a>
                        </div>

                        <p class="mt-6 max-w-[60ch] text-sm leading-relaxed text-slate-600">
                            Web Studio berisi 209 item katalog simulator untuk latihan sebelum UAT.
                            <a :href="postmanCollectionUrl" class="font-semibold text-teal-800 underline decoration-teal-300 underline-offset-4 hover:decoration-teal-800">Koleksi Postman</a>
                            memuat 30 request yang punya rute backend.
                        </p>
                    </div>

                    <figure class="min-w-0">
                        <div class="overflow-hidden rounded-2xl bg-slate-950 text-[13px] leading-relaxed shadow-[0_24px_48px_-24px_rgba(15,23,42,0.55)]">
                            <div class="border-b border-slate-800 px-5 py-3 text-xs font-semibold text-slate-300">Request dari SIMRS</div>
                            <pre class="overflow-x-auto px-5 py-4 font-mono text-slate-100"><code>{{ heroRequest }}</code></pre>
                            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 border-y border-slate-800 px-5 py-3 text-xs font-semibold text-slate-300">
                                <span>Respons gateway</span>
                                <span class="rounded bg-teal-900 px-1.5 py-0.5 text-teal-100">HTTP 200</span>
                                <span class="font-mono font-normal text-slate-400">X-Gateway-Mode: mock-simulation</span>
                            </div>
                            <pre class="overflow-x-auto px-5 py-4 font-mono text-teal-200"><code>{{ heroResponse }}</code></pre>
                        </div>
                        <figcaption class="mt-3 text-xs leading-relaxed text-slate-500">
                            Respons asli mode simulasi, dipersingkat. Data peserta berasal dari contoh katalog BPJS, bukan pasien nyata.
                        </figcaption>
                    </figure>
                </div>
            </section>

            <!-- Arsitektur -->
            <section id="arsitektur" class="scroll-mt-16 border-b border-slate-200 bg-slate-50 py-20 lg:py-24">
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div class="max-w-2xl">
                        <h2 class="text-3xl font-bold tracking-[-0.025em] text-slate-950 text-balance sm:text-4xl">Satu gateway di antara SIMRS dan BPJS</h2>
                        <p class="mt-4 text-base leading-relaxed text-slate-600">
                            SIMRS Anda tidak perlu tahu cara BPJS menandatangani dan mengenkripsi data. Semua itu terjadi di gateway, di dalam jaringan rumah sakit.
                        </p>
                    </div>

                    <ol class="mt-12 grid gap-px overflow-hidden rounded-2xl border border-slate-200 bg-slate-200 lg:grid-cols-3">
                        <li
                            v-for="step in flowSteps"
                            :key="step.title"
                            class="p-6 sm:p-8"
                            :class="step.featured ? 'bg-teal-900 text-teal-50' : 'bg-white'"
                        >
                            <svg class="h-6 w-6" :class="step.featured ? 'text-teal-200' : 'text-teal-700'" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" :d="step.icon" />
                            </svg>
                            <h3 class="mt-5 text-lg font-bold" :class="step.featured ? 'text-white' : 'text-slate-950'">{{ step.title }}</h3>
                            <p class="mt-1 text-sm font-semibold" :class="step.featured ? 'text-teal-200' : 'text-teal-800'">{{ step.carries }}</p>
                            <p class="mt-4 text-sm leading-relaxed" :class="step.featured ? 'text-teal-100' : 'text-slate-600'">{{ step.body }}</p>
                        </li>
                    </ol>
                </div>
            </section>

            <!-- Katalog -->
            <section id="katalog" class="scroll-mt-16 border-b border-slate-200 py-20 lg:py-24">
                <div class="mx-auto grid max-w-7xl gap-10 px-4 sm:px-6 lg:grid-cols-[0.75fr_1.25fr] lg:gap-16 lg:px-8">
                    <div class="lg:sticky lg:top-24 lg:self-start">
                        <h2 class="text-3xl font-bold tracking-[-0.025em] text-slate-950 text-balance sm:text-4xl">209 item simulator di 7 modul BPJS</h2>
                        <p class="mt-4 text-base leading-relaxed text-slate-600">
                            Setiap item punya contoh respons sukses dan gagal, untuk latihan sebelum UAT bersama BPJS cabang.
                        </p>
                        <p class="mt-4 text-sm leading-relaxed text-slate-600">
                            Item katalog berjalan di Web Studio sebagai simulasi. Rute backend yang sudah tersedia ada di koleksi Postman.
                        </p>
                        <Link href="/login" class="mt-6 inline-flex min-h-11 items-center gap-2 text-sm font-bold text-teal-800 hover:text-teal-950">
                            Buka Web Studio
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                            </svg>
                        </Link>
                    </div>

                    <ul class="divide-y divide-slate-200 border-y border-slate-200">
                        <li v-for="item in moduleList" :key="item.id" class="grid grid-cols-[1fr_auto] gap-x-6 py-6 sm:gap-x-8">
                            <div>
                                <h3 class="text-lg font-bold text-slate-950">{{ item.name }}</h3>
                                <p class="text-sm text-slate-500">{{ item.use }}</p>
                                <p class="mt-3 text-sm leading-relaxed text-slate-700">{{ item.highlights.join(' · ') }}</p>
                            </div>
                            <p class="text-sm text-slate-500 sm:text-right">
                                <span class="block text-2xl font-bold tabular-nums text-teal-800">{{ item.count }}</span>
                                item
                            </p>
                        </li>
                    </ul>
                </div>
            </section>

            <!-- Integrasi -->
            <section id="kode" class="scroll-mt-16 border-b border-slate-200 bg-slate-50 py-20 lg:py-24">
                <div class="mx-auto grid max-w-7xl gap-12 px-4 sm:px-6 lg:grid-cols-[0.8fr_1.2fr] lg:gap-16 lg:px-8">
                    <div>
                        <h2 class="text-3xl font-bold tracking-[-0.025em] text-slate-950 text-balance sm:text-4xl">Tiga langkah sampai request pertama</h2>
                        <ol class="mt-8 space-y-6">
                            <li class="grid grid-cols-[2rem_1fr] gap-4">
                                <span class="flex h-8 w-8 items-center justify-center rounded-full bg-teal-800 text-sm font-bold tabular-nums text-white">1</span>
                                <div>
                                    <h3 class="font-bold text-slate-950">Daftar akun klien</h3>
                                    <p class="mt-1 text-sm leading-relaxed text-slate-600">
                                        Buat akun di <Link href="/register" class="font-semibold text-teal-800 underline decoration-teal-300 underline-offset-4 hover:decoration-teal-800">halaman pendaftaran</Link>.
                                    </p>
                                </div>
                            </li>
                            <li class="grid grid-cols-[2rem_1fr] gap-4">
                                <span class="flex h-8 w-8 items-center justify-center rounded-full bg-teal-800 text-sm font-bold tabular-nums text-white">2</span>
                                <div>
                                    <h3 class="font-bold text-slate-950">Salin API key dari Portal Klien</h3>
                                    <p class="mt-1 text-sm leading-relaxed text-slate-600">Token lengkap hanya tampil sekali setelah dibuat. Simpan di variabel lingkungan, bukan di kode.</p>
                                </div>
                            </li>
                            <li class="grid grid-cols-[2rem_1fr] gap-4">
                                <span class="flex h-8 w-8 items-center justify-center rounded-full bg-teal-800 text-sm font-bold tabular-nums text-white">3</span>
                                <div>
                                    <h3 class="font-bold text-slate-950">Kirim dengan header Authorization</h3>
                                    <p class="mt-1 text-sm leading-relaxed text-slate-600">
                                        Pakai <code class="rounded bg-white px-1 py-0.5 font-mono text-[13px] text-slate-800">Authorization: Bearer</code>. Tambahkan <code class="rounded bg-white px-1 py-0.5 font-mono text-[13px] text-slate-800">X-Mock-Mode: true</code> untuk respons simulasi.
                                    </p>
                                </div>
                            </li>
                        </ol>
                    </div>

                    <figure class="min-w-0">
                        <div class="overflow-hidden rounded-2xl bg-slate-950 shadow-[0_24px_48px_-24px_rgba(15,23,42,0.55)]">
                            <div class="flex flex-wrap gap-1 border-b border-slate-800 p-2" role="group" aria-label="Bahasa contoh kode">
                                <button
                                    v-for="tab in codeTabs"
                                    :key="tab.id"
                                    type="button"
                                    class="min-h-11 rounded-lg px-3.5 text-sm font-semibold transition-colors"
                                    :class="activeCodeTab === tab.id ? 'bg-teal-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white'"
                                    :aria-pressed="activeCodeTab === tab.id"
                                    @click="activeCodeTab = tab.id"
                                >
                                    {{ tab.label }}
                                </button>
                            </div>
                            <pre class="overflow-x-auto p-5 font-mono text-[13px] leading-relaxed text-teal-200"><code>{{ codeSnippets[activeCodeTab] }}</code></pre>
                        </div>
                        <figcaption class="mt-3 text-xs text-slate-500">
                            <code class="font-mono">gateway-rs.lan</code> adalah contoh alamat gateway di intranet rumah sakit Anda.
                        </figcaption>
                    </figure>
                </div>
            </section>

            <!-- Open source -->
            <section id="open-source" class="scroll-mt-16 border-b border-slate-200 py-20 lg:py-24">
                <div class="mx-auto grid max-w-7xl gap-12 px-4 sm:px-6 lg:grid-cols-[1.1fr_0.9fr] lg:gap-16 lg:px-8">
                    <div>
                        <h2 class="text-3xl font-bold tracking-[-0.025em] text-slate-950 text-balance sm:text-4xl">Gratis, terbuka, dan dipasang di server rumah sakit Anda</h2>
                        <p class="mt-4 max-w-[60ch] text-base leading-relaxed text-slate-600">
                            Kode sumber berlisensi MIT. Pelajari, ubah, dan jalankan di intranet rumah sakit tanpa royalti.
                        </p>
                        <ul class="mt-8 space-y-3">
                            <li v-for="point in openSourceIncludes" :key="point" class="flex items-start gap-3 text-sm text-slate-700">
                                <svg class="mt-0.5 h-5 w-5 shrink-0 text-teal-700" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                </svg>
                                {{ point }}
                            </li>
                        </ul>
                        <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:flex-wrap">
                            <a
                                :href="githubZipUrl"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-teal-800 px-5 text-sm font-bold text-white hover:bg-teal-900 active:bg-teal-950 transition-colors"
                            >
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                </svg>
                                Unduh source code (.zip)
                            </a>
                            <a
                                :href="postmanCollectionUrl"
                                class="inline-flex min-h-12 items-center justify-center rounded-xl border border-slate-300 px-5 text-sm font-bold text-slate-800 hover:bg-slate-50 active:bg-slate-100 transition-colors"
                            >
                                Koleksi Postman (30 request)
                            </a>
                        </div>
                    </div>

                    <div class="space-y-4">
                        <article class="rounded-2xl border border-amber-200 bg-amber-50 p-6 sm:p-8">
                            <h3 class="text-xl font-bold text-slate-950">Dukung lewat Saweria</h3>
                            <p class="mt-2 text-sm leading-relaxed text-slate-700">
                                Donasi membiayai server demo publik, riset pembaruan katalog BPJS dan SATUSEHAT, serta pengembangan APM.
                            </p>
                            <a
                                :href="saweriaUrl"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="mt-6 inline-flex min-h-11 items-center justify-center rounded-xl bg-amber-400 px-5 text-sm font-bold text-slate-950 hover:bg-amber-300 active:bg-amber-500 transition-colors"
                            >
                                Dukung di saweria.co/fauzirahman05
                            </a>
                        </article>

                        <article class="rounded-2xl border border-slate-200 p-6 sm:p-8">
                            <h3 class="text-xl font-bold text-slate-950">Butuh bantuan setup?</h3>
                            <p class="mt-2 text-sm leading-relaxed text-slate-600">
                                Jasa opsional: instalasi on-premise, integrasi ke database SIMRS lama, pendampingan UAT BPJS cabang, dan pelatihan tim IT. Biaya sesuai ruang lingkup.
                            </p>
                            <a
                                :href="telegramConsultUrl"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="mt-6 inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-sky-300 bg-sky-50 px-5 text-sm font-bold text-sky-900 hover:bg-sky-100 active:bg-sky-200 transition-colors"
                            >
                                <svg class="h-4 w-4 fill-sky-600" viewBox="0 0 24 24" aria-hidden="true"><path :d="telegramIconPath" /></svg>
                                Konsultasi via Telegram
                            </a>
                        </article>
                    </div>
                </div>
            </section>

            <!-- APM (Anjungan Pasien Mandiri) -->
            <section id="apm" ref="apmSection" class="apm-section scroll-mt-16 relative overflow-hidden bg-slate-950 py-20 lg:py-28 text-slate-300">
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div class="grid items-center gap-12 lg:grid-cols-[1fr_0.9fr] lg:gap-16">
                        <div class="space-y-8">
                            <div class="space-y-5">
                                <h2 class="text-3xl font-bold tracking-[-0.025em] text-white sm:text-4xl sm:leading-[1.12] text-balance">
                                    Pasien daftar sendiri di kios. SEP terbit tanpa antre di loket.
                                </h2>
                                <p class="max-w-xl text-base leading-relaxed text-slate-400">
                                    <strong class="font-semibold text-slate-200">APM (Anjungan Pasien Mandiri)</strong> adalah antarmuka layar sentuh di lobi RS yang terhubung ke SIMRS dan BPJS Kesehatan. Pasien memilih poli dan mencetak SEP sendiri, petugas loket fokus melayani kasus khusus.
                                </p>

                                <div class="pt-2">
                                    <p id="apm-alur-label" class="mb-2.5 text-sm font-semibold text-slate-200">Pilih alur</p>
                                    <div role="group" aria-labelledby="apm-alur-label" class="grid grid-cols-1 sm:grid-cols-2 gap-2 p-1.5 rounded-xl bg-slate-900 border border-slate-800">
                                        <button
                                            type="button"
                                            :aria-pressed="activeApmTab === 'checkin'"
                                            :class="[
                                                activeApmTab === 'checkin' ? 'bg-teal-700 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-slate-200',
                                                'min-h-11 px-3.5 py-2.5 rounded-lg text-left transition-colors',
                                            ]"
                                            @click="activeApmTab = 'checkin'"
                                        >
                                            <span class="block text-sm font-bold">Check-in online</span>
                                            <span class="block text-xs opacity-80">Sudah booking di Mobile JKN / web</span>
                                        </button>
                                        <button
                                            type="button"
                                            :aria-pressed="activeApmTab === 'daftar'"
                                            :class="[
                                                activeApmTab === 'daftar' ? 'bg-teal-700 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-slate-200',
                                                'min-h-11 px-3.5 py-2.5 rounded-lg text-left transition-colors',
                                            ]"
                                            @click="activeApmTab = 'daftar'"
                                        >
                                            <span class="block text-sm font-bold">Daftar mandiri</span>
                                            <span class="block text-xs opacity-80">Pasien datang langsung (go-show)</span>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <ol class="space-y-4">
                                <li v-for="(step, idx) in apmSteps" :key="step.title" class="grid grid-cols-[2rem_1fr] gap-4">
                                    <span class="flex h-8 w-8 items-center justify-center rounded-full border border-teal-500/40 bg-teal-500/10 text-xs font-bold text-teal-300 tabular-nums">
                                        {{ idx + 1 }}
                                    </span>
                                    <div class="space-y-1 pt-0.5">
                                        <h3 class="text-sm font-bold text-white">{{ step.title }}</h3>
                                        <p class="max-w-md text-sm leading-relaxed text-slate-400">{{ step.body }}</p>
                                    </div>
                                </li>
                            </ol>

                            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 pt-2">
                                <Link
                                    href="/apm"
                                    class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-teal-400 hover:bg-teal-300 active:bg-teal-500 px-5 text-sm font-bold text-teal-950 transition-colors"
                                >
                                    Buka demo kios APM
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                                    </svg>
                                </Link>
                                <a
                                    :href="telegramApmUrl"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex min-h-12 items-center justify-center rounded-xl border border-slate-700 bg-slate-900 hover:bg-slate-800 px-5 text-sm font-semibold text-slate-200 transition-colors"
                                >
                                    Konsultasi implementasi RS
                                </a>
                            </div>
                        </div>

                        <figure class="relative mx-auto w-full max-w-md">
                            <div class="rounded-[1.75rem] border border-slate-700 bg-slate-900 p-3 shadow-[0_30px_60px_-20px_rgba(0,0,0,0.7)]">
                                <div class="overflow-hidden rounded-[1.1rem] bg-slate-50 text-slate-900">
                                    <div class="flex items-center justify-between bg-teal-800 px-5 py-3 text-white">
                                        <span class="text-xs font-bold">{{ activeApmTab === 'checkin' ? 'Check-In Mobile JKN' : 'Pendaftaran Mandiri BPJS' }}</span>
                                        <span class="text-[11px] tabular-nums text-teal-100">08:15</span>
                                    </div>
                                    <div class="space-y-4 p-5">
                                        <div class="space-y-1">
                                            <p class="text-[11px] font-semibold text-slate-500">
                                                {{ activeApmTab === 'checkin' ? 'Verifikasi Kode Booking' : 'Langkah 3 dari 3' }}
                                            </p>
                                            <p class="text-lg font-bold tracking-[-0.02em] text-slate-900">
                                                {{ activeApmTab === 'checkin' ? 'Check-In Berhasil Terkonfirmasi' : 'Pendaftaran Berhasil' }}
                                            </p>
                                        </div>
                                        <dl class="divide-y divide-slate-200 rounded-xl border border-slate-200 bg-white text-xs">
                                            <div class="flex justify-between px-4 py-2.5">
                                                <dt class="text-slate-500">{{ activeApmTab === 'checkin' ? 'Kode Booking' : 'Pasien' }}</dt>
                                                <dd class="font-semibold">{{ activeApmTab === 'checkin' ? 'JKN261001' : 'Ny. Rahmawati' }}</dd>
                                            </div>
                                            <div class="flex justify-between px-4 py-2.5">
                                                <dt class="text-slate-500">Poliklinik</dt>
                                                <dd class="font-semibold">Penyakit Dalam</dd>
                                            </div>
                                            <div class="flex justify-between px-4 py-2.5">
                                                <dt class="text-slate-500">Dokter</dt>
                                                <dd class="font-semibold">dr. Budi Santoso, Sp.PD</dd>
                                            </div>
                                            <div class="flex justify-between px-4 py-2.5">
                                                <dt class="text-slate-500">Status BPJS</dt>
                                                <dd class="font-semibold text-teal-700">
                                                    {{ activeApmTab === 'checkin' ? 'Task 3 Tercatat (Tiba di RS)' : 'SEP & Antrean Terbit' }}
                                                </dd>
                                            </div>
                                        </dl>
                                        <div class="flex items-center gap-2 rounded-xl bg-teal-50 px-4 py-3 text-xs font-semibold text-teal-900">
                                            <svg class="h-4 w-4 shrink-0 text-teal-700" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                                            </svg>
                                            Silakan ambil karcis antrean di bawah layar
                                        </div>
                                    </div>
                                </div>
                                <div class="mx-auto mt-3 h-1.5 w-40 rounded-full bg-slate-950 shadow-[inset_0_1px_2px_rgba(0,0,0,0.8)]"></div>
                            </div>

                            <div class="apm-ticket-clip mx-auto w-36">
                                <div class="apm-ticket mx-auto w-36 rounded-b-lg bg-white px-3 pb-3 pt-2 text-center text-slate-900 shadow-[0_12px_24px_-12px_rgba(0,0,0,0.6)]" :class="{ 'is-printed': apmPrinted }">
                                    <p class="text-[10px] font-semibold text-slate-500">Nomor antrean</p>
                                    <p class="text-2xl font-extrabold tracking-[-0.03em] tabular-nums text-teal-800">
                                        {{ activeApmTab === 'checkin' ? 'INT-001' : 'INT-002' }}
                                    </p>
                                    <p class="text-[10px] text-slate-500">Poli Penyakit Dalam</p>
                                </div>
                            </div>

                            <figcaption class="mt-4 text-center text-xs text-slate-400">
                                Ilustrasi layar kios. Nama pasien dan dokter adalah contoh.
                                <Link href="/apm" class="mt-2 flex min-h-11 items-center justify-center gap-1.5 text-sm font-bold text-teal-300 hover:text-teal-200">
                                    Buka layar kios penuh
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                                    </svg>
                                </Link>
                            </figcaption>
                        </figure>
                    </div>
                </div>
            </section>

            <!-- Versi & rilis -->
            <section id="versi" class="scroll-mt-16 border-b border-slate-200 bg-slate-50 py-20 lg:py-24">
                <div class="mx-auto grid max-w-7xl gap-10 px-4 sm:px-6 lg:grid-cols-[0.8fr_1.2fr] lg:gap-16 lg:px-8">
                    <div>
                        <h2 class="text-3xl font-bold tracking-[-0.025em] text-slate-950 sm:text-4xl">Catatan rilis</h2>
                        <p class="mt-4 text-base leading-relaxed text-slate-600">
                            Versi terpasang di server ini: <strong class="font-semibold tabular-nums text-slate-900">{{ currentVersion }}</strong><template v-if="releaseName">, {{ releaseName }}</template>.
                        </p>
                        <div class="mt-6 flex flex-wrap gap-x-6 gap-y-2">
                            <a :href="githubTagsUrl" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-11 items-center text-sm font-bold text-teal-800 underline decoration-teal-300 underline-offset-4 hover:decoration-teal-800">
                                Semua tag rilis di GitHub
                            </a>
                            <Link v-if="user && user.is_superadmin" href="/admin/version" class="inline-flex min-h-11 items-center text-sm font-bold text-teal-800 underline decoration-teal-300 underline-offset-4 hover:decoration-teal-800">
                                Buka console update
                            </Link>
                        </div>
                    </div>

                    <div v-if="latestRelease">
                        <article class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-8">
                            <p class="text-sm text-slate-500">
                                <span class="font-bold tabular-nums text-teal-800">{{ latestRelease.version }}</span>
                                <span aria-hidden="true"> · </span>
                                <time>{{ latestRelease.date }}</time>
                            </p>
                            <h3 class="mt-2 text-xl font-bold text-slate-950">{{ latestRelease.title }}</h3>
                            <ul class="mt-5 space-y-3 text-sm leading-relaxed text-slate-700">
                                <li v-for="point in latestRelease.highlights" :key="point" class="flex gap-3">
                                    <svg class="mt-0.5 h-5 w-5 shrink-0 text-teal-700" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                    </svg>
                                    {{ point }}
                                </li>
                            </ul>
                        </article>

                        <div v-if="olderReleases.length" class="mt-8">
                            <h3 class="text-sm font-bold text-slate-950">Versi sebelumnya</h3>
                            <ul class="mt-3 divide-y divide-slate-200 border-y border-slate-200 text-sm">
                                <li v-for="rel in olderReleases" :key="rel.version" class="grid gap-1 py-3 sm:grid-cols-[5rem_1fr_auto] sm:gap-4">
                                    <span class="font-bold tabular-nums text-slate-900">{{ rel.version }}</span>
                                    <span class="text-slate-700">{{ rel.title }}</span>
                                    <time class="text-slate-500">{{ rel.date }}</time>
                                </li>
                            </ul>
                        </div>
                    </div>
                    <p v-else class="text-sm text-slate-600">Belum ada catatan rilis.</p>
                </div>
            </section>

            <!-- FAQ -->
            <section id="faq" class="scroll-mt-16 py-20 lg:py-24">
                <div class="mx-auto grid max-w-7xl gap-10 px-4 sm:px-6 lg:grid-cols-[0.8fr_1.2fr] lg:gap-16 lg:px-8">
                    <div>
                        <h2 class="text-3xl font-bold tracking-[-0.025em] text-slate-950 text-balance sm:text-4xl">Pertanyaan yang sering muncul</h2>
                        <p class="mt-4 text-base leading-relaxed text-slate-600">
                            Belum terjawab? Tanya langsung lewat
                            <a :href="telegramGeneralUrl" target="_blank" rel="noopener noreferrer" class="font-semibold text-teal-800 underline decoration-teal-300 underline-offset-4 hover:decoration-teal-800">Telegram @{{ telegramHandle }}</a>.
                        </p>
                    </div>

                    <div class="divide-y divide-slate-200 border-y border-slate-200">
                        <details v-for="(faq, idx) in faqs" :key="faq.q" class="group" :open="idx === 0">
                            <summary class="flex min-h-14 list-none items-center justify-between gap-4 py-4 text-base font-semibold text-slate-950 hover:text-teal-900 [&::-webkit-details-marker]:hidden">
                                {{ faq.q }}
                                <svg class="h-5 w-5 shrink-0 text-teal-800 transition-transform group-open:rotate-180 motion-reduce:transition-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                </svg>
                            </summary>
                            <p class="max-w-[65ch] pb-5 text-sm leading-relaxed text-slate-600">{{ faq.a }}</p>
                        </details>
                    </div>
                </div>
            </section>
        </main>

        <footer class="py-10 text-sm text-slate-600">
            <div class="mx-auto flex max-w-7xl flex-col gap-4 px-4 sm:px-6 md:flex-row md:items-center md:justify-between lg:px-8">
                <p>
                    <span class="font-bold text-slate-900">SIMRS Gateway {{ currentVersion }}</span>
                    <span aria-hidden="true"> · </span>
                    Lisensi MIT, Ahmad Fauzi Rahman
                </p>
                <nav aria-label="Tautan footer" class="flex flex-wrap gap-x-5 gap-y-1">
                    <a href="#arsitektur" class="inline-flex min-h-11 items-center hover:text-slate-950">Arsitektur</a>
                    <a href="#katalog" class="inline-flex min-h-11 items-center hover:text-slate-950">Katalog</a>
                    <a href="#open-source" class="inline-flex min-h-11 items-center hover:text-slate-950">Open source</a>
                    <a :href="saweriaUrl" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-11 items-center font-semibold text-amber-800 hover:underline">Saweria</a>
                    <a :href="telegramGeneralUrl" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-11 items-center font-semibold text-sky-800 hover:underline">Telegram @{{ telegramHandle }}</a>
                </nav>
            </div>
        </footer>
    </div>
</template>
