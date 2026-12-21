<script setup lang="ts">
import { computed } from 'vue';
import { Head } from '@inertiajs/vue3';
import { Printer, ShieldCheck, X } from '@lucide/vue';

interface MahasiswaItem {
    id: number;
    nama: string;
    nim: string;
    prodi: string;
    dosen_pembimbing: string;
}

interface PrintProps {
    no_surat: string;
    nama_perusahaan: string;
    alamat_perusahaan: string;
    tgl_penerbitan: string;
    tgl_mulai: string;
    tgl_selesai: string;
    prodi?: string;
    jumlah_mahasiswa: number;
    mahasiswa_list: MahasiswaItem[];
    verification_url?: string | null;
    verification_token?: string | null;
    qr_code_data_uri?: string | null;
}

const props = defineProps<PrintProps>();

defineOptions({
    layout: undefined,
});

function resolveProdiFromNim(nim?: string): string {
    if (!nim) return 'Teknik Industri S-1';
    const cleanNim = nim.replace(/[.\-\s]/g, '').toUpperCase();
    if (cleanNim.startsWith('E11')) return 'Teknik Elektro S-1';
    if (cleanNim.startsWith('E12')) return 'Teknik Industri S-1';
    if (cleanNim.startsWith('E13')) return 'Teknik Biomedis S-1';
    return 'Teknik Industri S-1';
}

const prodiName = computed(() => {
    // 1. Resolve dinamis dari NIM mahasiswa
    if (props.mahasiswa_list && props.mahasiswa_list.length > 0) {
        const resolvedList = props.mahasiswa_list
            .map((m) => (m.nim ? resolveProdiFromNim(m.nim) : m.prodi))
            .filter(Boolean);
        const unique = [...new Set(resolvedList)];
        if (unique.length > 0) {
            return unique.join(' dan ');
        }
    }
    // 2. Gunakan props.prodi yang diteruskan dari backend
    if (props.prodi) return props.prodi;
    // 3. Fallback default sesuai ProdiService
    return 'Teknik Industri S-1';
});

function handlePrint() {
    window.print();
}

function handleClose() {
    if (window.opener) {
        window.close();
    } else {
        window.history.back();
    }
}
</script>

<template>
    <Head :title="`Surat Permohonan MBKM - ${props.no_surat}`" />

    <div class="min-h-screen bg-neutral-800 p-0 sm:p-6 print:bg-white print:p-0">
        <!-- Floating Actions Toolbar (Hidden on print) -->
        <div class="no-print fixed top-5 right-5 z-50 flex items-center gap-2 bg-slate-900/90 backdrop-blur-md text-white p-2.5 rounded-xl shadow-2xl border border-slate-700">
            <a
                v-if="props.verification_url"
                :href="props.verification_url"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold bg-emerald-600 hover:bg-emerald-500 text-white rounded-lg transition-colors cursor-pointer"
            >
                <ShieldCheck class="w-4 h-4" />
                <span>Uji Verifikasi QR</span>
            </a>
            <button
                @click="handlePrint"
                class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold bg-primary text-primary-foreground hover:bg-primary/90 rounded-lg transition-colors cursor-pointer shadow-md"
            >
                <Printer class="w-4 h-4" />
                <span>Cetak Surat MBKM</span>
            </button>
            <button
                @click="handleClose"
                class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold bg-slate-700 hover:bg-slate-600 text-white rounded-lg transition-colors cursor-pointer"
            >
                <X class="w-4 h-4" />
                <span>Tutup</span>
            </button>
        </div>

        <!-- ════════════════════════════════════════════════════ -->
        <!--  HALAMAN 1 – SURAT PERMOHONAN MBKM                  -->
        <!-- ════════════════════════════════════════════════════ -->
        <div class="page-a4">
            <div class="surat-content">
                <div class="halaman-surat">
                    <!-- Tanggal Kanan Atas -->
                    <div style="text-align: right; margin-bottom: 6px;">
                        Semarang, {{ props.tgl_penerbitan }}
                    </div>

                    <!-- Nomor / Lampiran / Hal -->
                    <div class="nomor-lampiran">
                        <table border="0" cellspacing="0" cellpadding="0">
                            <tbody>
                                <tr>
                                    <td width="80">Nomor</td>
                                    <td width="10">:</td>
                                    <td>{{ props.no_surat }}</td>
                                </tr>
                                <tr>
                                    <td>Lamp.</td>
                                    <td>:</td>
                                    <td>
                                        <template v-if="props.jumlah_mahasiswa > 1">
                                            1 (satu) lembar Daftar Mahasiswa
                                        </template>
                                        <template v-else>
                                            -
                                        </template>
                                    </td>
                                </tr>
                                <tr>
                                    <td>Hal</td>
                                    <td>:</td>
                                    <td style="font-weight: bold; text-decoration: underline;">Surat Pengantar Magang</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Tujuan Surat -->
                    <div class="tujuan-surat">
                        Kepada<br />
                        <strong>Yth. Pimpinan {{ props.nama_perusahaan }}</strong><br />
                        <span style="white-space: pre-line;">{{ props.alamat_perusahaan }}</span>
                    </div>

                    <!-- Isi Surat -->
                    <div class="isi-surat">
                        <p>Dengan hormat,</p>
                        <p>
                            Dengan ini kami menerangkan bahwa mahasiswa berikut merupakan mahasiswa aktif Program Studi {{ prodiName }}, Fakultas Teknologi Cerdas Universitas Dian Nuswantoro pada semester berjalan, dan kami mengantarkan serta merekomendasikan yang bersangkutan untuk mengikuti kegiatan magang di instansi/perusahaan yang Bapak/Ibu pimpin,
                            <template v-if="props.jumlah_mahasiswa > 1">
                                sebagaimana daftar terlampir.
                            </template>
                            <template v-else>
                                yaitu:
                            </template>
                        </p>
                    </div>

                    <!-- Tabel Mahasiswa (Halaman 1 jika 1 Mahasiswa) -->
                    <table v-if="props.jumlah_mahasiswa === 1" class="table-mhs">
                        <thead>
                            <tr>
                                <th style="width: 5%;">No.</th>
                                <th>Nama</th>
                                <th>NIM</th>
                                <th style="width: 25%;">Program Studi</th>
                                <th>Dosen Pembimbing</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(mhs, idx) in props.mahasiswa_list" :key="mhs.id">
                                <td style="text-align: center;">{{ idx + 1 }}</td>
                                <td>{{ mhs.nama }}</td>
                                <td>{{ mhs.nim }}</td>
                                <td>{{ mhs.prodi }}</td>
                                <td>{{ mhs.dosen_pembimbing }}</td>
                            </tr>
                        </tbody>
                    </table>

                    <!-- Penutup -->
                    <div class="penutup">
                        <p>
                            Pelaksanaan magang diharapkan dapat dimulai pada tanggal {{ props.tgl_mulai }}, dengan mempertimbangkan kesesuaian kalender akademik Universitas Dian Nuswantoro. Adapun waktu dan durasi pelaksanaan magang dapat disesuaikan dengan kebijakan serta kondisi perusahaan. Kegiatan magang ini merupakan bagian dari program pembelajaran di luar kampus yang ditempuh selama satu semester akademik, yaitu {{ props.tgl_mulai }} hingga {{ props.tgl_selesai }}, dengan pengakuan dan konversi hingga 20 (dua puluh) SKS oleh Universitas Dian Nuswantoro sesuai ketentuan akademik yang berlaku.
                        </p>
                        <p>
                            Surat pengantar ini kami sampaikan sebagai keterangan status mahasiswa aktif sekaligus pengantar pelaksanaan magang. Kami berharap Bapak/Ibu berkenan memberikan kesempatan magang kepada mahasiswa tersebut. Atas perhatian dan kerja sama Bapak/Ibu, kami mengucapkan terima kasih
                        </p>
                    </div>

                    <!-- Tanda Tangan & QR Verifikasi Kriptografis -->
                    <div class="ttd-qr-wrapper">
                        <div class="ttd-container">
                            <div class="ttd-jabatan">Hormat kami,</div>
                            <div class="ttd-fakultas">Dekan Fakultas Teknologi Cerdas<br />Universitas Dian Nuswantoro,</div>
                            <div class="ttd-nama">Prof. Ir. Heru Agus Santoso, Ph.D., IPM., ASEAN Eng.</div>
                            <div class="ttd-npp">NPP. 0686.11.1998.165</div>
                        </div>

                        <div v-if="props.qr_code_data_uri" class="qr-verifikasi-box">
                            <img
                                :src="props.qr_code_data_uri"
                                alt="QR Code Verifikasi Keaslian Surat"
                                class="qr-verifikasi-img"
                            />
                            <div class="qr-verifikasi-caption">
                                Scan QR untuk verifikasi<br />keaslian surat
                            </div>
                        </div>
                    </div>
                </div><!-- /halaman-surat -->
            </div><!-- /surat-content -->
        </div><!-- /page-a4 -->

        <!-- ════════════════════════════════════════════════════ -->
        <!--  HALAMAN 2 – LAMPIRAN (jika > 1 mahasiswa)          -->
        <!-- ════════════════════════════════════════════════════ -->
        <div v-if="props.jumlah_mahasiswa > 1" class="page-a4 page-lampiran">
            <div class="surat-content">
                <div class="halaman-lampiran">
                    <div class="lampiran-header">
                        <p style="margin: 0 0 4px 0;"><strong>Lampiran 1</strong></p>
                        <table border="0" cellspacing="0" cellpadding="0">
                            <tbody>
                                <tr>
                                    <td width="70" style="font-size: 11pt;">Nomor</td>
                                    <td width="10" style="font-size: 11pt;">:</td>
                                    <td style="font-size: 11pt;">{{ props.no_surat }}</td>
                                </tr>
                                <tr>
                                    <td style="font-size: 11pt;">Hal</td>
                                    <td style="font-size: 11pt;">:</td>
                                    <td style="font-size: 11pt;"><b>Surat Pengantar Magang</b></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <p style="font-weight: bold; margin-bottom: 10px; margin-top: 12px;">
                        Daftar Mahasiswa Peserta Magang 
                    </p>

                    <!-- Tabel Daftar Mahasiswa Lampiran -->
                    <table class="table-mhs">
                        <thead>
                            <tr>
                                <th style="width: 5%; text-align: center;">No.</th>
                                <th style="text-align: center;">NIM</th>
                                <th style="text-align: center;">Nama Mahasiswa</th>
                                <th style="text-align: center;">Program Studi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(mhs, idx) in props.mahasiswa_list" :key="`lamp-${mhs.id}`">
                                <td style="text-align: center;">{{ idx + 1 }}</td>
                                <td>{{ mhs.nim }}</td>
                                <td style="text-transform: uppercase;">{{ mhs.nama }}</td>
                                <td>{{ mhs.prodi }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
@page {
    size: A4 portrait;
    margin: 0;
}

.page-a4,
.page-a4 * {
    font-family: 'Times New Roman', Times, serif !important;
}

body {
    font-family: 'Times New Roman', Times, serif !important;
    font-size: 12pt;
    line-height: 1.5;
    background-color: #fff;
    color: #000;
    margin: 0;
    padding: 0;
}

.page-a4 {
    width: 21cm;
    min-height: 29.7cm;
    margin: 0 auto;
    position: relative;
    background-color: #fff;
    background-image: url('/image/kop_surat.png');
    background-repeat: no-repeat;
    background-size: cover;
    background-position: top left;
}

@media screen {
    .page-a4 {
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.25);
        margin-bottom: 30px;
    }
}

.surat-content {
    padding: 3.8cm 2.54cm 2cm 2cm;
    min-height: 29.7cm;
    position: relative;
    font-family: 'Times New Roman', Times, serif;
    font-size: 12pt;
    color: #000;
}

.nomor-lampiran {
    margin-bottom: 18px;
}

.nomor-lampiran table td {
    vertical-align: top;
    padding: 0;
}

.tujuan-surat {
    margin-bottom: 18px;
}

.isi-surat {
    text-align: justify;
    margin-bottom: 8px;
}

.isi-surat p {
    margin: 0 0 10px 0;
}

.table-mhs {
    width: 100%;
    border-collapse: collapse;
    margin: 12px 0;
    font-size: 8pt;
}

.table-mhs th,
.table-mhs td {
    border: 1px solid black;
    padding: 5px 8px;
    text-align: left;
    vertical-align: middle;
}

.table-mhs th {
    font-weight: bold;
    text-align: center;
}

.penutup {
    text-align: justify;
    margin-top: 10px;
    margin-bottom: 16px;
}

.penutup p {
    margin: 0 0 10px 0;
}

.ttd-qr-wrapper {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 16px;
    page-break-inside: avoid;
    break-inside: avoid;
}

.ttd-container {
    text-align: left;
    page-break-inside: avoid;
    break-inside: avoid;
}

.qr-verifikasi-box {
    text-align: center;
    width: 3.5cm;
    flex-shrink: 0;
    margin-top: 2px;
}

.qr-verifikasi-img {
    width: 2.35cm;
    height: 2.35cm;
    display: block;
    margin: 0 auto 4px auto;
    border: 1px solid #d4d4d4;
    padding: 2px;
    background-color: #fff;
}

.qr-verifikasi-caption {
    font-size: 7.5pt;
    line-height: 1.25;
    color: #222;
}

.ttd-jabatan {
    font-weight: normal;
}

.ttd-fakultas {
    font-weight: normal;
    margin-bottom: 30px;
}

.ttd-nama {
    font-weight: bold;
    text-decoration: underline;
}

.ttd-npp {
    font-weight: normal;
}

.lampiran-header {
    margin-bottom: 16px;
}

.lampiran-header table td {
    vertical-align: top;
    padding: 1px 0;
}

@media print {
    .no-print {
        display: none !important;
    }

    .page-a4 {
        width: 21cm !important;
        height: 29.7cm !important;
        max-height: 29.7cm !important;
        box-shadow: none !important;
        margin: 0 auto !important;
        overflow: hidden !important;
        page-break-after: always !important;
        break-after: page !important;
        page-break-inside: avoid !important;
        break-inside: avoid !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
        background-size: 21cm 29.7cm !important;
        box-sizing: border-box !important;
    }

    .page-lampiran {
        page-break-before: always !important;
        break-before: page !important;
    }
}
</style>
