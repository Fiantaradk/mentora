import type { InertiaLinkProps } from '@inertiajs/vue3';
import type { Component } from 'vue';
import {
    BookOpen,
    Briefcase,
    Building2,
    Calendar,
    FileCheck,
    FileSignature,
    GraduationCap,
    LayoutGrid,
    MapPin,
    Printer,
    School,
    ShieldCheck,
    UserCheck,
    Users,
} from '@lucide/vue';
import { dashboard } from '@/routes';
import lokasikp from '@/routes/lokasi-kp';
import matakuliah from '@/routes/matakuliah';
import periodeAkademik from '@/routes/periode-akademik';
import user from '@/routes/user';
import kelas from '@/routes/kelas';

export interface NavConfigItem {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
    icon: Component;
    roles?: string[];
    capability?: string;
}

export const mainNavConfig: NavConfigItem[] = [
    {
        title: 'Dashboard',
        href: dashboard(),
        icon: LayoutGrid,
    },
    // Admin & Super Admin
    {
        title: 'Penerbitan Surat',
        href: '/penerbitan-surat',
        icon: FileSignature,
        roles: ['super admin', 'admin'],
    },
    {
        title: 'Verifikasi Berkas',
        href: '/verifikasi-berkas',
        icon: FileCheck,
        roles: ['super admin', 'admin'],
    },
    {
        title: 'Jadwal Ujian',
        href: '/admin/rekap-jadwal',
        icon: Calendar,
        roles: ['super admin', 'admin'],
    },
    // Koordinator
    {
        title: 'Kelas',
        href: kelas.index(),
        icon: School,
        roles: ['koordinator'],
    },
    {
        title: 'Verifikasi Pengajuan',
        href: '/koordinator/verifikasi-pengajuan',
        icon: ShieldCheck,
        roles: ['koordinator'],
        capability: 'can_access_verifikasi_pengajuan',
    },
    {
        title: 'Uji Kelayakan',
        href: '/koordinator/uji-kelayakan',
        icon: ShieldCheck,
        roles: ['koordinator'],
    },
    {
        title: 'Penjadwalan Ujian',
        href: '/koordinator/ujian',
        icon: Calendar,
        roles: ['koordinator'],
    },
    {
        title: 'Rekap Jadwal',
        href: '/koordinator/rekap-jadwal',
        icon: Printer,
        roles: ['koordinator'],
    },
    {
        title: 'Rekap Nilai',
        href: '/koordinator/rekap-nilai',
        icon: FileCheck,
        roles: ['koordinator'],
    },
    {
        title: 'Verifikasi Dokumen Final',
        href: '/koordinator/dokumen-final',
        icon: FileCheck,
        roles: ['koordinator'],
    },
    // Dosen
    {
        title: 'Persetujuan Perwalian',
        href: '/dosen/verifikasi-perwalian',
        icon: UserCheck,
        roles: ['dosen'],
    },
    {
        title: 'Kelompok',
        href: '/dosen/kelompok',
        icon: Users,
        roles: ['dosen'],
    },
    {
        title: 'Logbook Review',
        href: '/dosen/logbook-review',
        icon: BookOpen,
        roles: ['dosen'],
    },
    {
        title: 'Uji Kelayakan',
        href: '/dosen/uji-kelayakan',
        icon: ShieldCheck,
        roles: ['dosen'],
    },
    {
        title: 'Penilaian Ujian',
        href: '/dosen/ujian',
        icon: Calendar,
        roles: ['dosen'],
    },
    {
        title: 'Dokumen Final & Manuscript',
        href: '/dosen/dokumen-final',
        icon: FileCheck,
        roles: ['dosen'],
    },
    // Mahasiswa
    {
        title: 'Pengajuan KP',
        href: '/mahasiswa/kp-pengajuan',
        icon: Briefcase,
        roles: ['mahasiswa'],
    },
    {
        title: 'Pengajuan MBKM',
        href: '/mahasiswa/mbkm-pengajuan',
        icon: GraduationCap,
        roles: ['mahasiswa'],
        capability: 'can_access_mbkm',
    },
    {
        title: 'Logbook Bimbingan',
        href: '/mahasiswa/logbook',
        icon: BookOpen,
        roles: ['mahasiswa'],
    },
    {
        title: 'Pengajuan Seminar Publikasi',
        href: '/mahasiswa/seminar',
        icon: GraduationCap,
        roles: ['mahasiswa'],
        capability: 'can_access_seminar',
    },
    {
        title: 'Jadwal Ujian',
        href: '/mahasiswa/jadwal-ujian',
        icon: Calendar,
        roles: ['mahasiswa'],
    },
    {
        title: 'Upload Dokumen Final',
        href: '/mahasiswa/dokumen-final',
        icon: FileCheck,
        roles: ['mahasiswa'],
    },
];

export const masterNavConfig: NavConfigItem[] = [
    {
        title: 'Program Studi',
        href: '/prodi',
        icon: Building2,
        roles: ['super admin'],
    },
    {
        title: 'Users',
        href: user.index(),
        icon: Users,
        roles: ['super admin'],
    },
    {
        title: 'Periode Akademik',
        href: periodeAkademik.index(),
        icon: Calendar,
        roles: ['super admin'],
    },
    {
        title: 'Matakuliah',
        href: matakuliah.index(),
        icon: BookOpen,
        roles: ['super admin', 'koordinator'],
        capability: 'can_access_matakuliah',
    },
    {
        title: 'Konversi MBKM',
        href: '/mbkm-matakuliah',
        icon: GraduationCap,
        roles: ['super admin', 'koordinator'],
        capability: 'can_access_mbkm_master',
    },
    {
        title: 'Lokasi KP',
        href: lokasikp.index(),
        icon: MapPin,
        roles: ['super admin'],
    },
];
