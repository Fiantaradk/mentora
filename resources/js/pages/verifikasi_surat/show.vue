<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';

interface MahasiswaItem {
    nama: string;
    nim: string;
    prodi: string;
    dosen_pembimbing: string;
}

interface SuratData {
    jenis_label: string;
    no_surat: string;
    nama_perusahaan: string;
    alamat_perusahaan: string;
    tgl_penerbitan: string;
    tgl_mulai: string;
    tgl_selesai: string;
    db_synced: boolean;
    mahasiswa_list: MahasiswaItem[];
}

interface CryptoMeta {
    version: number;
    algorithm: string;
    kdf: string;
    iv_bits: number;
    tag_bits: number;
    salt_hex_preview: string;
    iv_hex: string;
    tag_hex_preview: string;
    ciphertext_bytes: number;
    decrypt_ms: number;
}

interface IntegrityCheck {
    label: string;
    passed: boolean;
}

const props = defineProps<{
    status: 'idle' | 'valid' | 'invalid';
    token: string;
    message: string | null;
    surat: SuratData | null;
    crypto_meta?: CryptoMeta | null;
    integrity_checks?: IntegrityCheck[];
}>();

defineOptions({
    layout: undefined,
});

const form = useForm({
    token: props.token || '',
});

function submitToken() {
    form.post('/verifikasi-surat', {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head title="Verifikasi Surat Pengantar — FTC UDINUS" />

    <div class="flex min-h-screen flex-col justify-between bg-neutral-50 px-4 py-8 text-neutral-900 sm:py-12">
        <main class="mx-auto w-full max-w-2xl overflow-hidden rounded-md border border-neutral-200 bg-white">
            <!-- Header Institusi -->
            <header class="flex items-center gap-3.5 border-b border-neutral-200 px-6 py-5">
                <img
                    src="/image/logo.png"
                    alt="Logo Universitas Dian Nuswantoro"
                    class="h-10 w-10 shrink-0 object-contain"
                />
                <div class="min-w-0">
                    <p class="text-xs text-neutral-500">
                        Fakultas Teknologi Cerdas · Universitas Dian Nuswantoro
                    </p>
                    <h1 class="text-base font-semibold text-neutral-900">
                        Verifikasi Surat Pengantar
                    </h1>
                </div>
            </header>

            <!-- Status Verifikasi -->
            <section
                v-if="props.status !== 'idle'"
                role="status"
                aria-live="polite"
                class="border-b border-l-4 border-b-neutral-200 px-6 py-4"
                :class="{
                    'border-l-emerald-600 bg-emerald-50/40': props.status === 'valid' && props.surat?.db_synced,
                    'border-l-amber-600 bg-amber-50/40': props.status === 'valid' && !props.surat?.db_synced,
                    'border-l-red-600 bg-red-50/40': props.status === 'invalid',
                }"
            >
                <p
                    class="text-sm font-semibold"
                    :class="{
                        'text-emerald-900': props.status === 'valid' && props.surat?.db_synced,
                        'text-amber-900': props.status === 'valid' && !props.surat?.db_synced,
                        'text-red-900': props.status === 'invalid',
                    }"
                >
                    <template v-if="props.status === 'valid' && props.surat?.db_synced">
                        Surat Terverifikasi
                    </template>
                    <template v-else-if="props.status === 'valid'">
                        Perlu Konfirmasi
                    </template>
                    <template v-else>
                        Tidak Valid
                    </template>
                </p>
                <p v-if="props.message" class="mt-0.5 text-xs leading-relaxed text-neutral-700">
                    {{ props.message }}
                </p>
            </section>

            <!-- Data Inti Surat -->
            <section v-if="props.status === 'valid' && props.surat" class="px-6 py-5">
                <dl class="divide-y divide-neutral-100 text-sm">
                    <div class="grid grid-cols-1 gap-1 py-2.5 sm:grid-cols-[160px_1fr]">
                        <dt class="text-xs font-medium text-neutral-500 sm:text-sm sm:font-normal">Jenis Surat</dt>
                        <dd class="text-neutral-900">{{ props.surat.jenis_label }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-1 py-2.5 sm:grid-cols-[160px_1fr]">
                        <dt class="text-xs font-medium text-neutral-500 sm:text-sm sm:font-normal">Nomor Surat</dt>
                        <dd class="font-medium text-neutral-900">{{ props.surat.no_surat }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-1 py-2.5 sm:grid-cols-[160px_1fr]">
                        <dt class="text-xs font-medium text-neutral-500 sm:text-sm sm:font-normal">Tanggal Surat</dt>
                        <dd class="text-neutral-900">{{ props.surat.tgl_penerbitan }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-1 py-2.5 sm:grid-cols-[160px_1fr]">
                        <dt class="text-xs font-medium text-neutral-500 sm:text-sm sm:font-normal">Instansi Tujuan</dt>
                        <dd class="text-neutral-900">
                            <span class="font-medium">{{ props.surat.nama_perusahaan }}</span>
                            <div
                                v-if="props.surat.alamat_perusahaan && props.surat.alamat_perusahaan !== '-'"
                                class="mt-0.5 text-xs text-neutral-600"
                            >
                                {{ props.surat.alamat_perusahaan }}
                            </div>
                        </dd>
                    </div>
                    <div class="grid grid-cols-1 gap-1 py-2.5 sm:grid-cols-[160px_1fr]">
                        <dt class="text-xs font-medium text-neutral-500 sm:text-sm sm:font-normal">Periode</dt>
                        <dd class="text-neutral-900">{{ props.surat.tgl_mulai }} s.d. {{ props.surat.tgl_selesai }}</dd>
                    </div>
                </dl>

                <div class="mt-6">
                    <h2 class="mb-2 text-xs font-semibold uppercase tracking-wide text-neutral-500">
                        Daftar Mahasiswa
                    </h2>
                    <div class="overflow-x-auto rounded border border-neutral-200">
                        <table class="w-full border-collapse text-left">
                            <thead>
                                <tr class="border-b border-neutral-200 bg-neutral-50 text-xs font-medium text-neutral-600">
                                    <th scope="col" class="w-10 px-3 py-2 text-center">No</th>
                                    <th scope="col" class="px-3 py-2">Nama</th>
                                    <th scope="col" class="px-3 py-2">NIM</th>
                                    <th scope="col" class="px-3 py-2">Program Studi</th>
                                    <th scope="col" class="px-3 py-2">Dosen Pembimbing</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-100 text-xs sm:text-sm">
                                <tr v-for="(mhs, idx) in props.surat.mahasiswa_list" :key="`${mhs.nim}-${idx}`">
                                    <td class="px-3 py-2 text-center text-neutral-500">{{ idx + 1 }}</td>
                                    <td class="px-3 py-2 font-medium text-neutral-900">{{ mhs.nama }}</td>
                                    <td class="px-3 py-2 font-mono text-xs text-neutral-700">{{ mhs.nim }}</td>
                                    <td class="px-3 py-2 text-neutral-700">{{ mhs.prodi }}</td>
                                    <td class="px-3 py-2 text-neutral-700">{{ mhs.dosen_pembimbing }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Rincian Teknis Kriptografi (terlipat secara bawaan) -->
                <details
                    v-if="props.crypto_meta"
                    class="mt-6 rounded border border-neutral-200 bg-neutral-50/70"
                >
                    <summary class="cursor-pointer select-none px-4 py-2.5 text-xs font-medium text-neutral-700 hover:text-neutral-900">
                        Rincian Teknis Verifikasi Kriptografi ({{ props.crypto_meta.algorithm }} · {{ props.crypto_meta.kdf }})
                    </summary>
                    <div class="border-t border-neutral-200 px-4 py-3 text-xs">
                        <dl class="grid grid-cols-1 gap-x-6 gap-y-2 sm:grid-cols-2">
                            <div class="flex justify-between gap-2 border-b border-neutral-100 pb-1.5 sm:block sm:border-b-0 sm:pb-0">
                                <dt class="text-neutral-500">Algoritma Enkripsi</dt>
                                <dd class="font-mono font-medium text-neutral-900">{{ props.crypto_meta.algorithm }} (v{{ props.crypto_meta.version }})</dd>
                            </div>
                            <div class="flex justify-between gap-2 border-b border-neutral-100 pb-1.5 sm:block sm:border-b-0 sm:pb-0">
                                <dt class="text-neutral-500">Derivasi Kunci (KDF)</dt>
                                <dd class="font-mono font-medium text-neutral-900">{{ props.crypto_meta.kdf }}</dd>
                            </div>
                            <div class="flex justify-between gap-2 border-b border-neutral-100 pb-1.5 sm:block sm:border-b-0 sm:pb-0">
                                <dt class="text-neutral-500">IV / Nonce ({{ props.crypto_meta.iv_bits }} bit)</dt>
                                <dd class="break-all font-mono text-neutral-800">{{ props.crypto_meta.iv_hex }}</dd>
                            </div>
                            <div class="flex justify-between gap-2 border-b border-neutral-100 pb-1.5 sm:block sm:border-b-0 sm:pb-0">
                                <dt class="text-neutral-500">Authentication Tag ({{ props.crypto_meta.tag_bits }} bit)</dt>
                                <dd class="font-mono text-neutral-800">{{ props.crypto_meta.tag_hex_preview }}</dd>
                            </div>
                            <div class="flex justify-between gap-2 border-b border-neutral-100 pb-1.5 sm:block sm:border-b-0 sm:pb-0">
                                <dt class="text-neutral-500">Salt HKDF (preview)</dt>
                                <dd class="font-mono text-neutral-800">{{ props.crypto_meta.salt_hex_preview }}</dd>
                            </div>
                            <div class="flex justify-between gap-2">
                                <dt class="text-neutral-500">Ukuran Ciphertext / Waktu Dekripsi</dt>
                                <dd class="font-mono text-neutral-800">{{ props.crypto_meta.ciphertext_bytes }} byte · {{ props.crypto_meta.decrypt_ms }} ms</dd>
                            </div>
                        </dl>

                        <div v-if="props.integrity_checks && props.integrity_checks.length" class="mt-3 border-t border-neutral-200 pt-2.5">
                            <p class="mb-1.5 font-medium text-neutral-700">Pemeriksaan Konsistensi Data Sistem</p>
                            <ul class="grid grid-cols-1 gap-1 sm:grid-cols-2">
                                <li
                                    v-for="check in props.integrity_checks"
                                    :key="check.label"
                                    class="flex items-center gap-1.5"
                                    :class="check.passed ? 'text-emerald-700' : 'text-amber-700'"
                                >
                                    <span class="font-mono font-bold">{{ check.passed ? '✓' : '!' }}</span>
                                    <span>{{ check.label }}</span>
                                </li>
                            </ul>
                        </div>
                    </div>
                </details>
            </section>

            <!-- Form Verifikasi Manual (hanya tampil saat belum valid) -->
            <section v-if="props.status !== 'valid'" class="px-6 py-5">
                <p id="token-help" class="text-xs leading-relaxed text-neutral-600">
                    Pindai QR Code pada surat pengantar cetak, atau masukkan tautan/kode verifikasi secara manual.
                </p>

                <form action="/verifikasi-surat" method="POST" class="mt-4 space-y-3" @submit.prevent="submitToken">
                    <div>
                        <label for="token-input" class="mb-1.5 block text-xs font-medium text-neutral-800">
                            Tautan atau Kode Verifikasi
                        </label>
                        <textarea
                            id="token-input"
                            v-model="form.token"
                            name="token"
                            rows="2"
                            required
                            autocomplete="off"
                            autocorrect="off"
                            autocapitalize="none"
                            spellcheck="false"
                            :aria-invalid="Boolean(form.errors.token)"
                            aria-describedby="token-help token-error"
                            placeholder="Tempel tautan atau kode verifikasi surat..."
                            class="w-full rounded border border-neutral-300 bg-white px-3 py-2 font-mono text-xs text-neutral-900 focus:border-neutral-900 focus:outline-none"
                        />
                        <p v-if="form.errors.token" id="token-error" class="mt-1 text-xs text-red-600">
                            {{ form.errors.token }}
                        </p>
                    </div>

                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="inline-flex items-center justify-center rounded bg-neutral-900 px-4 py-2 text-xs font-medium text-white transition hover:bg-neutral-800 disabled:opacity-60 cursor-pointer"
                    >
                        {{ form.processing ? 'Memverifikasi...' : 'Verifikasi' }}
                    </button>
                </form>
            </section>
        </main>

        <footer class="mt-6 text-center text-xs text-neutral-500">
            Universitas Dian Nuswantoro · Fakultas Teknologi Cerdas
        </footer>
    </div>
</template>
