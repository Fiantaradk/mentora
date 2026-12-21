<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pemberitahuan Jadwal {{ $tipeJadwal }}</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f4f6f9;
            color: #333333;
            margin: 0;
            padding: 0;
            line-height: 1.6;
        }
        .container {
            max-width: 600px;
            margin: 30px auto;
            background: #ffffff;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
        }
        .header {
            background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%);
            color: #ffffff;
            padding: 25px 30px;
            text-align: center;
        }
        .header h1 {
            margin: 0;
            font-size: 22px;
            font-weight: 700;
            letter-spacing: 0.5px;
        }
        .header p {
            margin: 5px 0 0 0;
            font-size: 14px;
            opacity: 0.9;
        }
        .badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            margin-top: 10px;
            background: rgba(255, 255, 255, 0.2);
            color: #ffffff;
        }
        .content {
            padding: 30px;
        }
        .greeting {
            font-size: 16px;
            margin-bottom: 15px;
        }
        .role-alert {
            background-color: #eff6ff;
            border-left: 4px solid #3b82f6;
            padding: 12px 16px;
            border-radius: 0 8px 8px 0;
            margin-bottom: 25px;
            font-size: 14px;
            color: #1e40af;
        }
        .card {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 25px;
        }
        .card-title {
            font-size: 15px;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 15px;
            border-bottom: 2px solid #e2e8f0;
            padding-bottom: 8px;
        }
        .info-table {
            width: 100%;
            border-collapse: collapse;
        }
        .info-table td {
            padding: 8px 0;
            font-size: 14px;
            vertical-align: top;
        }
        .info-table td.label {
            width: 35%;
            color: #64748b;
            font-weight: 600;
        }
        .info-table td.value {
            width: 65%;
            color: #0f172a;
            font-weight: 500;
        }
        .list-section {
            margin-top: 15px;
        }
        .list-item {
            font-size: 13px;
            padding: 4px 0;
            color: #334155;
        }
        .footer {
            background-color: #f1f5f9;
            padding: 20px 30px;
            text-align: center;
            font-size: 12px;
            color: #64748b;
            border-top: 1px solid #e2e8f0;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Mentora - KPTA</h1>
            <p>{{ $isUpdate ? 'Perubahan Jadwal' : 'Pemberitahuan Jadwal' }} {{ $tipeJadwal }}</p>
            <span class="badge">{{ $details['matakuliah'] ?? '-' }}</span>
        </div>

        <div class="content">
            <div class="greeting">
                Yth. Bapak/Ibu/Saudara/i <strong>{{ $recipientName }}</strong>,
            </div>

            <div class="role-alert">
                Pemberitahuan bahwa Anda dijadwalkan sebagai <strong>{{ $recipientRole }}</strong> dalam kegiatan {{ $tipeJadwal }}.
            </div>

            <div class="card">
                <div class="card-title">Rincian Pelaksanaan {{ $tipeJadwal }}</div>
                <table class="info-table">
                    <tr>
                        <td class="label">Mata Kuliah</td>
                        <td class="value">: {{ $details['matakuliah'] ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td class="label">Kelompok</td>
                        <td class="value">: {{ $details['kelompok'] ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td class="label">Judul Proyek/TA</td>
                        <td class="value">: {{ $details['judul'] ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td class="label">Hari / Tanggal</td>
                        <td class="value">: {{ $details['tanggal_formatted'] ?? $details['tanggal'] ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td class="label">Waktu / Jam</td>
                        <td class="value">: {{ $details['jam_mulai'] ?? '-' }} - {{ $details['jam_selesai'] ?? '-' }} WIB</td>
                    </tr>
                    <tr>
                        <td class="label">Ruangan</td>
                        <td class="value">: {{ $details['ruang'] ?? '-' }}</td>
                    </tr>
                </table>
            </div>

            @if(!empty($details['penguji_list']))
            <div class="card">
                <div class="card-title">Tim Penguji</div>
                <div class="list-section">
                    @foreach($details['penguji_list'] as $penguji)
                        <div class="list-item">
                            • <strong>{{ $penguji['name'] }}</strong> ({{ ucfirst($penguji['peran']) }})
                        </div>
                    @endforeach
                </div>
            </div>
            @endif

            @if(!empty($details['peserta_list']))
            <div class="card">
                <div class="card-title">Peserta Mahasiswa</div>
                <div class="list-section">
                    @foreach($details['peserta_list'] as $peserta)
                        <div class="list-item">
                            • <strong>{{ $peserta['name'] }}</strong> (NIM: {{ $peserta['nim'] }})
                        </div>
                    @endforeach
                </div>
            </div>
            @endif

            <p style="font-size: 14px; color: #475569;">
                Mohon untuk dapat hadir tepat waktu sesuai jadwal yang telah ditentukan. Terima kasih atas perhatian dan kerja samanya.
            </p>
        </div>

        <div class="footer">
            <p>Email ini dikirimkan secara otomatis oleh Sistem Informasi KPTA (Mentora).</p>
            <p>&copy; {{ date('Y') }} KPTA Mentora. All rights reserved.</p>
        </div>
    </div>
</body>
</html>
