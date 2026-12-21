<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Printer, ArrowLeft, X } from '@lucide/vue';

interface PengajuanProps {
    id: number;
    nama_mahasiswa: string;
    npp_nim: string;
    mhs_id: string;
    semester_periode: string | null;
    tahun_ajaran_periode: string | null;
    nama_dosbing: string;
    nama_perusahaan: string;
    rencana_topik: string;
    rencana_tgl_mulai: string | null;
    rencana_tgl_selesai: string | null;
    no_surat_permohonan: string | null;
}

interface MahasiswaProps {
    semester: number;
    total_sks: number;
    ipk: number;
    status_lulus_statistik: number;
    status_ambil_metopel: number;
    no_telp: string;
    email: string;
}

interface SignaturesProps {
    ttd_doswali?: string | null;
    ttd_koordinator?: string | null;
    ttd_dosbing?: string | null;
    ttd_sekretariat?: string | null;
    ttd_mhs?: string | null;
}

const props = defineProps<{
    pengajuan: PengajuanProps;
    mahasiswa: MahasiswaProps;
    signatures?: SignaturesProps;
}>();

defineOptions({
    layout: undefined,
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

function formatDate(dateStr: string | null): string {
    if (!dateStr) return '___________';
    const date = new Date(dateStr);
    if (isNaN(date.getTime())) return dateStr;
    return new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'long', year: 'numeric' }).format(date);
}

const todayFormatted = new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'long', year: 'numeric' }).format(new Date());

const semesterPeriodeStr = props.pengajuan.semester_periode 
    ? props.pengajuan.semester_periode.toUpperCase() 
    : (props.mahasiswa.semester % 2 === 1 ? 'GANJIL' : 'GENAP');

const tahunAjaranStr = props.pengajuan.tahun_ajaran_periode || '___________/___________';
const isPraKp = props.mahasiswa.semester < 6;

const sks = props.mahasiswa.total_sks;
const ipk = props.mahasiswa.ipk;
const statLulus = props.mahasiswa.status_lulus_statistik === 1;
const ambilMetopel = props.mahasiswa.status_ambil_metopel === 1;

const syaratSmstr5Sks = sks >= 90;
const syaratSmstr5Ipk = ipk >= 2.0;
const syaratSmstr5Stat = statLulus;

const syaratSmstr6Sks = sks >= 108;
const syaratSmstr6Ipk = ipk >= 2.0;
const syaratSmstr6Stat = statLulus;
const syaratSmstr6Met = ambilMetopel;
</script>

<template>
    <Head :title="`KP-A1 - Formulir Pengajuan KP - ${pengajuan.nama_mahasiswa}`" />

    <div class="min-h-screen bg-neutral-800 p-0 sm:p-6 print:bg-white print:p-0 flex flex-col items-center">
        <!-- Floating Actions Toolbar (Hidden on print) -->
        <div class="no-print fixed top-5 right-5 z-50 flex items-center gap-2 bg-slate-900/90 backdrop-blur-md text-white p-2.5 rounded-xl shadow-2xl border border-slate-700">
            <button
                @click="handlePrint"
                class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold bg-primary text-primary-foreground hover:bg-primary/90 rounded-lg transition-colors cursor-pointer shadow-md"
            >
                <Printer class="w-4 h-4" />
                <span>Cetak / Print</span>
            </button>
            <button
                @click="handleClose"
                class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold bg-slate-700 hover:bg-slate-600 text-white rounded-lg transition-colors cursor-pointer"
            >
                <X class="w-4 h-4" />
                <span>Tutup</span>
            </button>
        </div>

        <!-- PAPER CONTAINER -->
        <div class="paper-container bg-white text-black font-serif shadow-2xl relative print:shadow-none print:w-full print:p-0">
            <!-- Kode Form Pojok Kanan Atas -->
            <div class="kode-form">KP-A1</div>

            <!-- HEADER -->
            <div class="header flex items-center gap-3 pb-1 pr-36">
                <div class="logo-box w-16 h-16 shrink-0">
                    <img src="/image/logo.png" alt="Logo UDINUS" class="w-full h-full object-contain" />
                </div>
                <div class="header-text text-center flex-1">
                    <div class="fak-name text-sm font-bold leading-snug">FAKULTAS TEKNOLOGI CERDAS</div>
                    <div class="univ-name text-base font-bold leading-tight">UNIVERSITAS DIAN NUSWANTORO</div>
                    <div class="address text-[10px] font-normal mt-0.5">Jl. Nakula I No. 5- 11 Semarang 50131, Telp : (024) 70793733, Fax : (024) 3569684</div>
                </div>
            </div>

            <hr class="divider-double border-t-4 border-double border-black my-1" />
            <hr class="divider-thin border-t border-black mb-3" />

            <!-- JUDUL -->
            <div class="judul text-center font-bold text-sm underline mb-0.5">FORMULIR PENGAJUAN KERJA PRAKTIK</div>
            <div class="sub-judul text-center font-bold text-xs mb-3">SEMESTER {{ semesterPeriodeStr }} TAHUN {{ tahunAjaranStr }}</div>

            <!-- IDENTITAS MAHASISWA -->
            <div class="identity-grid grid grid-cols-2 gap-x-4 gap-y-1 text-xs mb-2">
                <div class="field-row flex items-baseline gap-1">
                    <span class="w-16 shrink-0 font-medium">Nama</span>
                    <span class="w-2 text-center">:</span>
                    <span class="flex-1 border-b border-black font-semibold uppercase px-1">{{ pengajuan.nama_mahasiswa }}</span>
                </div>
                <div class="field-row flex items-baseline gap-1">
                    <span class="w-16 shrink-0 font-medium">NIM</span>
                    <span class="w-2 text-center">:</span>
                    <span class="flex-1 border-b border-black font-semibold px-1">{{ pengajuan.npp_nim }}</span>
                </div>
                <div class="field-row flex items-baseline gap-1">
                    <span class="w-16 shrink-0 font-medium">Telepon</span>
                    <span class="w-2 text-center">:</span>
                    <span class="flex-1 border-b border-black px-1">{{ mahasiswa.no_telp }}</span>
                </div>
                <div class="field-row flex items-baseline gap-1">
                    <span class="w-16 shrink-0 font-medium">E-mail</span>
                    <span class="w-2 text-center">:</span>
                    <span class="flex-1 border-b border-black px-1">{{ mahasiswa.email }}</span>
                </div>
            </div>

            <!-- Status KP Row -->
            <div class="status-kp-row flex items-center gap-4 text-xs mb-3">
                <span class="w-16 shrink-0 font-medium">Status KP</span>
                <span class="w-2 text-center">:</span>
                <div class="flex items-center gap-6">
                    <label class="flex items-center gap-1.5 cursor-default">
                        <span :class="['cb-box w-3.5 h-3.5 border border-black inline-flex items-center justify-center font-bold text-[10px]', !isPraKp ? 'bg-black text-white' : '']">
                            <template v-if="!isPraKp">✓</template>
                        </span>
                        <span>PRA-KP (BELUM KRS)</span>
                    </label>
                    <label class="flex items-center gap-1.5 cursor-default">
                        <span :class="['cb-box w-3.5 h-3.5 border border-black inline-flex items-center justify-center font-bold text-[10px]', isPraKp ? 'bg-black text-white' : '']">
                            <template v-if="isPraKp">✓</template>
                        </span>
                        <span>KP (SUDAH KRS)</span>
                    </label>
                </div>
            </div>

            <!-- MAIN TABLE -->
            <table class="main-tbl w-full border-collapse border border-black text-xs">
                <thead>
                    <tr class="bg-gray-100/50 print:bg-transparent">
                        <th class="border border-black p-1.5 w-[22%] text-center font-bold">Penanggungjawab</th>
                        <th class="border border-black p-1.5 w-[60%] text-center font-bold">Keterangan</th>
                        <th class="border border-black p-1.5 w-[18%] text-center font-bold">Tanda Tangan<br>Penanggungjawab</th>
                    </tr>
                </thead>
                <tbody>
                    <!-- ROW: Dosen Wali -->
                    <tr>
                        <td class="border border-black p-2 font-bold align-middle">Dosen Wali</td>
                        <td class="border border-black p-2">
                            <div class="flex gap-4">
                                <!-- Smstr 5 -->
                                <div class="flex-1 space-y-1">
                                    <div class="font-bold underline flex items-center gap-1">
                                        <span :class="['w-2.5 h-2.5 rounded-full border border-black inline-block', mahasiswa.semester === 5 ? 'bg-black' : '']"></span>
                                        <span>Smstr 5</span>
                                    </div>
                                    <div class="flex items-center gap-1 text-[11px]">
                                        <span :class="['w-3 h-3 border border-black inline-flex items-center justify-center text-[9px] font-bold', syaratSmstr5Sks ? 'bg-black text-white' : '']">
                                            <template v-if="syaratSmstr5Sks">✓</template>
                                        </span>
                                        <span>min. 90 SKS (s/d smstr 5)</span>
                                    </div>
                                    <div class="flex items-center gap-1 text-[11px]">
                                        <span :class="['w-3 h-3 border border-black inline-flex items-center justify-center text-[9px] font-bold', syaratSmstr5Ipk ? 'bg-black text-white' : '']">
                                            <template v-if="syaratSmstr5Ipk">✓</template>
                                        </span>
                                        <span>IPK min. 2,00</span>
                                    </div>
                                    <div class="flex items-center gap-1 text-[11px]">
                                        <span :class="['w-3 h-3 border border-black inline-flex items-center justify-center text-[9px] font-bold', syaratSmstr5Stat ? 'bg-black text-white' : '']">
                                            <template v-if="syaratSmstr5Stat">✓</template>
                                        </span>
                                        <span>Lulus MK Statistik</span>
                                    </div>
                                </div>
                                <!-- Smstr 6+ -->
                                <div class="flex-1 space-y-1 border-l border-gray-300 pl-3 print:border-black">
                                    <div class="font-bold underline flex items-center gap-1">
                                        <span :class="['w-2.5 h-2.5 rounded-full border border-black inline-block', mahasiswa.semester >= 6 ? 'bg-black' : '']"></span>
                                        <span>Smstr 6, dst.</span>
                                    </div>
                                    <div class="flex items-center gap-1 text-[11px]">
                                        <span :class="['w-3 h-3 border border-black inline-flex items-center justify-center text-[9px] font-bold', syaratSmstr6Sks ? 'bg-black text-white' : '']">
                                            <template v-if="syaratSmstr6Sks">✓</template>
                                        </span>
                                        <span>min. 108 SKS (s/d smstr 6)</span>
                                    </div>
                                    <div class="flex items-center gap-1 text-[11px]">
                                        <span :class="['w-3 h-3 border border-black inline-flex items-center justify-center text-[9px] font-bold', syaratSmstr6Ipk ? 'bg-black text-white' : '']">
                                            <template v-if="syaratSmstr6Ipk">✓</template>
                                        </span>
                                        <span>IPK min. 2,00</span>
                                    </div>
                                    <div class="flex items-center gap-1 text-[11px]">
                                        <span :class="['w-3 h-3 border border-black inline-flex items-center justify-center text-[9px] font-bold', syaratSmstr6Stat ? 'bg-black text-white' : '']">
                                            <template v-if="syaratSmstr6Stat">✓</template>
                                        </span>
                                        <span>Lulus MK Statistik</span>
                                    </div>
                                    <div class="flex items-center gap-1 text-[11px]">
                                        <span :class="['w-3 h-3 border border-black inline-flex items-center justify-center text-[9px] font-bold', syaratSmstr6Met ? 'bg-black text-white' : '']">
                                            <template v-if="syaratSmstr6Met">✓</template>
                                        </span>
                                        <span>Sedang ambil MK Metopel</span>
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td class="border border-black p-2 text-center align-middle">
                            <img v-if="signatures?.ttd_doswali" :src="signatures.ttd_doswali" alt="TTD Dosen Wali" class="max-h-11 max-w-[90px] object-contain mx-auto" />
                            <span v-else class="text-xl font-bold">✔</span>
                        </td>
                    </tr>

                    <!-- ROW: Koordinator KP -->
                    <tr>
                        <td class="border border-black p-2 font-bold align-middle">Koordinator KP</td>
                        <td class="border border-black p-2 space-y-1">
                            <div class="text-[11px]">Dosen Pembimbing yang ditunjuk:</div>
                            <div class="border-b border-black px-1 font-semibold min-h-[1.4em]">{{ pengajuan.nama_dosbing }}</div>
                        </td>
                        <td class="border border-black p-2 text-center align-middle">
                            <img v-if="signatures?.ttd_koordinator" :src="signatures.ttd_koordinator" alt="TTD Koordinator KP" class="max-h-11 max-w-[90px] object-contain mx-auto" />
                            <span v-else class="text-xl font-bold">✔</span>
                        </td>
                    </tr>

                    <!-- ROW: Dosen Pembimbing -->
                    <tr>
                        <td class="border border-black p-2 font-bold align-middle">Dosen Pembimbing</td>
                        <td class="border border-black p-2 space-y-2">
                            <div>
                                <div class="text-[11px]">Rencana Lokasi:</div>
                                <div class="border-b border-black px-1 font-semibold">{{ pengajuan.nama_perusahaan }}</div>
                            </div>
                            <div>
                                <div class="text-[11px]">Rencana Topik:</div>
                                <div class="border-b border-black px-1 font-semibold">{{ pengajuan.rencana_topik }}</div>
                            </div>
                            <div class="text-[11px] pt-1">
                                Rencana Waktu Pelaksanaan:&nbsp;
                                <span class="border-b border-black px-2 font-semibold">{{ formatDate(pengajuan.rencana_tgl_mulai) }}</span>
                                &nbsp;s/d&nbsp;
                                <span class="border-b border-black px-2 font-semibold">{{ formatDate(pengajuan.rencana_tgl_selesai) }}</span>
                            </div>
                        </td>
                        <td class="border border-black p-2 text-center align-middle">
                            <img v-if="signatures?.ttd_dosbing" :src="signatures.ttd_dosbing" alt="TTD Dosen Pembimbing" class="max-h-11 max-w-[90px] object-contain mx-auto" />
                            <span v-else class="text-xl font-bold">✔</span>
                        </td>
                    </tr>

                    <!-- ROW: Sekretariat -->
                    <tr>
                        <td class="border border-black p-2 font-bold align-middle">Sekretariat</td>
                        <td class="border border-black p-2 space-y-1">
                            <div class="flex items-center gap-1.5 text-[11px]">
                                <span class="w-3 h-3 border border-black bg-black text-white inline-flex items-center justify-center text-[9px] font-bold">✓</span>
                                <span>Kertas KOP FT dan Amplop FT</span>
                            </div>
                            <div class="flex items-center gap-1.5 text-[11px] pt-1">
                                <span :class="['w-3 h-3 border border-black inline-flex items-center justify-center text-[9px] font-bold', pengajuan.no_surat_permohonan ? 'bg-black text-white' : '']">
                                    <template v-if="pengajuan.no_surat_permohonan">✓</template>
                                </span>
                                <span>Nomor Surat:</span>
                            </div>
                            <div class="border-b border-black px-1 font-bold min-h-[1.4em]">{{ pengajuan.no_surat_permohonan || '-' }}</div>
                        </td>
                        <td class="border border-black p-2 text-center align-middle">
                            <img v-if="signatures?.ttd_sekretariat" :src="signatures.ttd_sekretariat" alt="TTD Sekretariat" class="max-h-11 max-w-[90px] object-contain mx-auto" />
                            <span v-else class="text-xl font-bold">✔</span>
                        </td>
                    </tr>

                    <!-- ROW: Koordinator KP (Syarat Lampiran) -->
                    <tr>
                        <td class="border border-black p-2 font-bold align-middle">Koordinator KP</td>
                        <td class="border border-black p-2 space-y-1">
                            <div class="flex items-center gap-1.5 text-[11px]">
                                <span class="w-3 h-3 border border-black bg-black text-white inline-flex items-center justify-center text-[9px] font-bold">✓</span>
                                <span>Surat Permohonan ber-KOP Fakultas Teknologi Cerdas <strong>(wajib)</strong></span>
                            </div>
                            <div class="flex items-center gap-1.5 text-[11px]">
                                <span class="w-3 h-3 border border-black inline-flex items-center justify-center text-[9px] font-bold"></span>
                                <span>Proposal (<strong>opsional</strong>, bila perusahaan membutuhkan)</span>
                            </div>
                        </td>
                        <td class="border border-black p-2 text-center align-middle">
                            <img v-if="signatures?.ttd_koordinator" :src="signatures.ttd_koordinator" alt="TTD Koordinator KP" class="max-h-11 max-w-[90px] object-contain mx-auto" />
                            <span v-else class="text-xl font-bold">✔</span>
                        </td>
                    </tr>
                </tbody>
            </table>

            <p class="text-[10px] mt-1.5 italic">* Berikan tanda centang (√) pada tanda ○ dan □</p>

            <!-- Tanda Tangan Mahasiswa -->
            <div class="ttd-mhs mt-4 flex justify-end">
                <div class="ttd-block text-center min-w-[200px]">
                    <div class="text-xs mb-1 text-right">Semarang, {{ todayFormatted }}</div>
                    <div class="h-16 flex items-center justify-center">
                        <img v-if="signatures?.ttd_mhs" :src="signatures.ttd_mhs" alt="TTD Mahasiswa" class="max-h-14 max-w-[120px] object-contain" />
                    </div>
                    <div class="text-xs font-bold uppercase underline border-b border-transparent inline-block">
                        {{ pengajuan.nama_mahasiswa }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
.paper-container,
.paper-container * {
    font-family: 'Times New Roman', Times, serif !important;
}

.paper-container {
    width: 210mm;
    min-height: 297mm;
    padding: 15mm 18mm 18mm;
    box-sizing: border-box;
}

.kode-form {
    position: absolute;
    top: 14mm;
    right: 18mm;
    border: 2.5px solid #000;
    padding: 4px 14px;
    font-size: 14pt;
    font-weight: bold;
    letter-spacing: 2px;
}

@media print {
    .no-print {
        display: none !important;
    }
    html, body {
        background: #ffffff !important;
        margin: 0 !important;
        padding: 0 !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
    .paper-container {
        width: 210mm !important;
        max-width: 210mm !important;
        min-height: auto !important;
        padding: 10mm 14mm !important;
        margin: 0 auto !important;
        box-shadow: none !important;
        box-sizing: border-box !important;
        page-break-after: avoid !important;
        page-break-inside: avoid !important;
        break-inside: avoid !important;
    }
    tr, .ttd-mhs, .ttd-block {
        page-break-inside: avoid !important;
        break-inside: avoid !important;
    }
    @page {
        size: A4 portrait;
        margin: 0;
    }
}
</style>
