<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rekap Presensi Anggota</title>
    <style>
        * {
            font-family: 'Times-Roman', 'Times New Roman', Times, serif;
        }

        body {
            margin: 0;
            padding: 28px 30px;
            color: #000;
            font-size: 11px;
            line-height: 1.35;
        }

        .kop table {
            width: 100%;
            border-collapse: collapse;
        }

        .kop .col {
            vertical-align: middle;
        }

        .kop .logo {
            width: 74px;
            height: 74px;
            object-fit: contain;
        }

        .kop-ukm {
            font-size: 12px;
            font-weight: bold;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        .kop-nama {
            font-size: 19px;
            font-weight: bold;
            color: #FF0000;
            text-transform: uppercase;
            line-height: 1.15;
            margin-top: 2px;
        }

        .kop-univ {
            font-size: 13px;
            font-weight: bold;
            text-transform: uppercase;
            margin-top: 2px;
        }

        .kop-alamat {
            font-size: 9px;
            font-style: italic;
            margin-top: 3px;
        }

        .kop-line-thick {
            border-top: 3px solid #000;
            margin-top: 8px;
            font-size: 0;
            line-height: 0;
        }

        .kop-line-thin {
            border-top: 1px solid #000;
            margin-top: 2px;
            font-size: 0;
            line-height: 0;
        }

        .judul {
            text-align: center;
            margin: 20px 0 2px;
            font-size: 15px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .subjudul {
            text-align: center;
            font-size: 11px;
            margin-bottom: 18px;
        }

        table.identitas {
            width: 78%;
            margin: 0 auto 18px;
            border-collapse: collapse;
            font-size: 11px;
        }

        table.identitas td {
            padding: 2px 0;
            vertical-align: top;
        }

        table.identitas td.label {
            width: 90px;
        }

        table.identitas td.colon {
            width: 14px;
            text-align: center;
        }

        table.identitas td.value {
            font-weight: bold;
        }

        table.data {
            width: 100%;
            border-collapse: collapse;
            font-size: 10px;
        }

        table.data th,
        table.data td {
            border: 1px solid #555;
            padding: 6px 8px;
            vertical-align: middle;
        }

        table.data th {
            background: #E5E7EB;
            color: #111;
            font-size: 9px;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            text-align: center;
        }

        table.data td.num {
            width: 30px;
            text-align: center;
        }

        table.data td.tanggal {
            width: 190px;
        }

        table.data td.status {
            width: 85px;
            text-align: center;
        }

        .badge {
            display: inline-block;
            padding: 2px 7px;
            border-radius: 8px;
            font-size: 9px;
            font-weight: bold;
        }

        .ringkasan {
            margin-top: 18px;
        }

        .ringkasan-title {
            font-size: 11px;
            font-weight: bold;
            margin-bottom: 6px;
        }

        table.ringkasan-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 10px;
        }

        table.ringkasan-table td {
            border: 1px solid #777;
            padding: 7px 8px;
            text-align: center;
        }

        table.ringkasan-table td.label {
            background: #F3F4F6;
            font-weight: bold;
            text-align: left;
        }

        .footer {
            margin-top: 22px;
            font-size: 8px;
            color: #555;
            text-align: right;
        }
    </style>
</head>
<body>
    @php
        $logoData = function (?string $path): ?string {
            if (! $path) {
                return null;
            }

            $absolute = is_file($path) ? $path : public_path($path);

            if (! is_file($absolute)) {
                return null;
            }

            $ext = strtolower(pathinfo($absolute, PATHINFO_EXTENSION));
            $mimes = [
                'jpg' => 'image/jpeg',
                'jpeg' => 'image/jpeg',
                'png' => 'image/png',
                'gif' => 'image/gif',
                'svg' => 'image/svg+xml',
                'webp' => 'image/webp',
            ];

            return 'data:'.($mimes[$ext] ?? 'image/png').';base64,'.base64_encode(file_get_contents($absolute));
        };

        $logoKiri = $logoData($settings->logo_unit_kegiatan ?? null);
        $logoKanan = $logoData($settings->logo_universitas ?? null);

        $statusMeta = [
            'hadir' => ['Hadir', '#065F46', '#D1FAE5'],
            'izin' => ['Izin', '#1D4ED8', '#DBEAFE'],
            'sakit' => ['Sakit', '#92400E', '#FEF3C7'],
            'alfa' => ['Alfa', '#B91C1C', '#FEE2E2'],
        ];

        $sumberLabel = [
            'scan' => 'Scan QR',
            'manual' => 'Input manual',
            'otomatis' => 'Rekap otomatis',
            'izin_disetujui' => 'Izin disetujui',
        ];
    @endphp

    <!-- Kop Surat -->
    <div class="kop">
        <table cellpadding="0" cellspacing="0">
            <tr>
                <td class="col" width="18%" align="center">
                    @if ($logoKiri)
                        <img src="{{ $logoKiri }}" class="logo" alt="Logo Unit Kegiatan">
                    @endif
                </td>
                <td class="col" width="64%" align="center">
                    <div class="kop-ukm">UNIT KEGIATAN MAHASISWA</div>
                    <div class="kop-nama">{{ strtoupper($settings->nama_unit_kegiatan ?? 'UKM Taekwondo') }}</div>
                    <div class="kop-univ">{{ strtoupper($settings->nama_universitas ?? '') }}</div>
                    <div class="kop-alamat">{{ $settings->alamat_sekretariat ?? '' }}</div>
                </td>
                <td class="col" width="18%" align="center">
                    @if ($logoKanan)
                        <img src="{{ $logoKanan }}" class="logo" alt="Logo Universitas">
                    @endif
                </td>
            </tr>
        </table>
        <div class="kop-line-thick"></div>
        <div class="kop-line-thin"></div>
    </div>

    <div class="judul">REKAP PRESENSI ANGGOTA</div>
    <div class="subjudul">Periode: {{ $periodeLabel }}</div>

    <!-- Identitas Anggota -->
    <table class="identitas" cellpadding="0" cellspacing="0">
        <tr>
            <td class="label">Nama</td>
            <td class="colon">:</td>
            <td class="value">{{ $anggota->nama_lengkap ?: '-' }}</td>
        </tr>
        <tr>
            <td class="label">NIM</td>
            <td class="colon">:</td>
            <td class="value">{{ $anggota->nim ?: '-' }}</td>
        </tr>
        <tr>
            <td class="label">Fakultas</td>
            <td class="colon">:</td>
            <td class="value">{{ $anggota->fakultas?->nama_fakultas ?: '-' }}</td>
        </tr>
        <tr>
            <td class="label">Prodi</td>
            <td class="colon">:</td>
            <td class="value">{{ $anggota->programStudi?->nama_prodi ?: '-' }}</td>
        </tr>
    </table>

    <!-- Tabel Rekap -->
    <table class="data">
        <thead>
            <tr>
                <th class="num">No</th>
                <th>Hari / Tanggal</th>
                <th>Status</th>
                <th>Keterangan</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($absensi as $item)
                @php
                    [$statusLabel, $statusColor, $statusBg] = $statusMeta[$item->status] ?? [ucfirst($item->status), '#374151', '#E5E7EB'];
                    $keterangan = [];

                    if ($item->waktu_scan) {
                        $keterangan[] = 'Absen '.$item->waktu_scan->format('H:i').' WIB';
                    }

                    if (isset($sumberLabel[$item->sumber])) {
                        $keterangan[] = $sumberLabel[$item->sumber];
                    }
                @endphp
                <tr>
                    <td class="num">{{ $loop->iteration }}</td>
                    <td class="tanggal">{{ \Carbon\Carbon::parse($item->tanggal)->locale('id')->translatedFormat('l, d F Y') }}</td>
                    <td class="status">
                        <span class="badge" style="color: {{ $statusColor }}; background-color: {{ $statusBg }};">{{ $statusLabel }}</span>
                    </td>
                    <td>{{ $keterangan ? implode(' · ', $keterangan) : '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" style="text-align: center; color: #6B7280; padding: 18px 8px;">
                        Tidak ada data presensi pada periode ini.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <!-- Ringkasan Kehadiran -->
    <div class="ringkasan">
        <div class="ringkasan-title">Ringkasan Kehadiran</div>
        <table class="ringkasan-table">
            <tr>
                <td class="label" width="28%">Hadir</td>
                <td>{{ $ringkasan['hadir'] }}</td>
                <td class="label" width="28%">Izin</td>
                <td>{{ $ringkasan['izin'] }}</td>
            </tr>
            <tr>
                <td class="label">Sakit</td>
                <td>{{ $ringkasan['sakit'] }}</td>
                <td class="label">Alfa</td>
                <td>{{ $ringkasan['alfa'] }}</td>
            </tr>
        </table>
    </div>

    <div class="footer">
        Dokumen ini dihasilkan otomatis oleh Sistem Absensi {{ $settings->nama_unit_kegiatan ?? 'UKM Taekwondo' }}.
    </div>
</body>
</html>
