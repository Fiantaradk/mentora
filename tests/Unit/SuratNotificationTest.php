<?php

use App\Notifications\SuratDiterbitkanNotification;

it('delivers surat notification strictly through database channel', function () {
    $notification = new SuratDiterbitkanNotification(
        jenis: 'KP',
        nomorSurat: '001/B.15/UDN-FTI/2026',
        namaPerusahaan: 'PT Telkom Indonesia',
        formId: 42,
        url: '/mahasiswa/kp-pengajuan',
    );

    expect($notification->via(new stdClass))->toBe(['database']);
});

it('builds KP database notification payload with target url and letter info', function () {
    $notification = new SuratDiterbitkanNotification(
        jenis: 'KP',
        nomorSurat: '001/B.15/UDN-FTI/2026',
        namaPerusahaan: 'PT Telkom Indonesia',
        formId: 42,
        url: '/mahasiswa/kp-pengajuan',
    );

    $payload = $notification->toDatabase(new stdClass);

    expect($payload)->toMatchArray([
        'category' => 'surat_kp',
        'title' => 'Surat Pengantar KP Siap Dicetak',
        'nomor_surat' => '001/B.15/UDN-FTI/2026',
        'perusahaan' => 'PT Telkom Indonesia',
        'form_id' => 42,
        'url' => '/mahasiswa/kp-pengajuan',
    ]);
    expect($payload['message'])
        ->toContain('001/B.15/UDN-FTI/2026')
        ->toContain('PT Telkom Indonesia');
});

it('builds MBKM database notification payload with target url and letter info', function () {
    $notification = new SuratDiterbitkanNotification(
        jenis: 'MBKM',
        nomorSurat: '002/B.15/UDN-FTI/2026',
        namaPerusahaan: 'PT GoTo Gojek Tokopedia',
        formId: 77,
        url: '/mahasiswa/mbkm-pengajuan',
    );

    $payload = $notification->toDatabase(new stdClass);

    expect($payload)->toMatchArray([
        'category' => 'surat_mbkm',
        'title' => 'Surat Pengantar MBKM Siap Dicetak',
        'nomor_surat' => '002/B.15/UDN-FTI/2026',
        'perusahaan' => 'PT GoTo Gojek Tokopedia',
        'form_id' => 77,
        'url' => '/mahasiswa/mbkm-pengajuan',
    ]);
    expect($payload['message'])
        ->toContain('002/B.15/UDN-FTI/2026')
        ->toContain('PT GoTo Gojek Tokopedia');
});

