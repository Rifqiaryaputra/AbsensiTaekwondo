<?php

namespace Tests\Feature;

use App\Livewire\AnggotaDashboard;
use App\Models\Absensi;
use App\Models\Anggota;
use App\Models\Jadwal;
use App\Models\PengaturanProfil;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;
use Tests\Concerns\SeedsFakultasProdi;
use Tests\TestCase;

class AnggotaRekapPdfTest extends TestCase
{
    use RefreshDatabase;
    use SeedsFakultasProdi;

    private function anggotaUser(string $nim, string $nama): array
    {
        [$fakultas, $prodi] = $this->fakultasProdi('Fakultas Teknik', 'Informatika');

        $anggota = Anggota::create([
            'id_anggota' => 'TKD'.substr($nim, 0, 2).'-'.substr($nim, -3),
            'nama_lengkap' => $nama,
            'nim' => $nim,
            'tanggal_lahir' => '2003-01-01',
            'jenis_kelamin' => 'L',
            'no_whatsapp' => '08123',
            'fakultas_id' => $fakultas->id,
            'program_studi_id' => $prodi->id,
            'qr_code' => 'qr-codes/test.svg',
        ]);

        $user = User::factory()->create([
            'role' => User::ROLE_ANGGOTA,
            'anggota_id' => $anggota->id,
        ]);

        return [$anggota, $user];
    }

    public function test_export_pdf_uses_selected_month_and_sanitized_filename(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-15 10:00:00', 'Asia/Jakarta'));

        try {
            [, $user] = $this->anggotaUser('221111901', 'Rifqi Arya Putra');
            $this->actingAs($user);

            $jadwal = Jadwal::create([
                'hari' => 'Rabu',
                'jam_start' => '18:15:00',
                'jam_close' => '18:50:00',
            ]);

            Absensi::create([
                'anggota_id' => $user->anggota_id,
                'jadwal_id' => $jadwal->id,
                'tanggal' => '2026-12-02',
                'status' => Absensi::STATUS_HADIR,
                'sumber' => Absensi::SUMBER_SCAN,
                'waktu_scan' => Carbon::parse('2026-12-02 18:30:00', 'Asia/Jakarta'),
            ]);

            Absensi::create([
                'anggota_id' => $user->anggota_id,
                'jadwal_id' => $jadwal->id,
                'tanggal' => '2026-11-30',
                'status' => Absensi::STATUS_ALFA,
                'sumber' => Absensi::SUMBER_OTOMATIS,
            ]);

            Livewire::test(AnggotaDashboard::class)
                ->set('bulanTerpilih', '12-2026')
                ->call('exportPdf')
                ->assertFileDownloaded(
                    'Rifqi_Arya_Putra_rekapAbsen_Desember_2026.pdf',
                    null,
                    'application/pdf'
                );
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_pdf_view_contains_letterhead_identity_and_attendance_summary(): void
    {
        $logoDir = public_path('logos');
        File::ensureDirectoryExists($logoDir);

        $logoPath = $logoDir.DIRECTORY_SEPARATOR.'test-rekap.png';
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAusB9Wl2nWQAAAAASUVORK5CYII=');
        file_put_contents($logoPath, $png);

        try {
            [$anggota] = $this->anggotaUser('221111902', 'Rifqi Arya Putra');

            $settings = PengaturanProfil::create([
                'logo_unit_kegiatan' => 'logos/test-rekap.png',
                'logo_universitas' => 'logos/test-rekap.png',
                'nama_unit_kegiatan' => 'UKM Taekwondo UAD',
                'nama_universitas' => 'Universitas Ahmad Dahlan',
                'alamat_sekretariat' => 'Jl. Ringroad Selatan, Yogyakarta',
            ]);

            $jadwal = Jadwal::create([
                'hari' => 'Rabu',
                'jam_start' => '18:15:00',
                'jam_close' => '18:50:00',
            ]);

            $absensi = collect([
                Absensi::create([
                    'anggota_id' => $anggota->id,
                    'jadwal_id' => $jadwal->id,
                    'tanggal' => '2026-12-02',
                    'status' => Absensi::STATUS_HADIR,
                    'sumber' => Absensi::SUMBER_SCAN,
                    'waktu_scan' => Carbon::parse('2026-12-02 18:30:00', 'Asia/Jakarta'),
                ]),
                Absensi::create([
                    'anggota_id' => $anggota->id,
                    'jadwal_id' => $jadwal->id,
                    'tanggal' => '2026-12-09',
                    'status' => Absensi::STATUS_IZIN,
                    'sumber' => Absensi::SUMBER_IZIN_DISETUJUI,
                ]),
            ]);

            $html = view('pdf.rekap-presensi-anggota', [
                'anggota' => $anggota->loadMissing(['fakultas', 'programStudi']),
                'absensi' => $absensi,
                'ringkasan' => ['hadir' => 1, 'izin' => 1, 'sakit' => 0, 'alfa' => 0],
                'settings' => $settings,
                'periode' => Carbon::parse('2026-12-01'),
                'periodeLabel' => 'Desember 2026',
            ])->render();

            $this->assertStringContainsString('data:image/png;base64,', $html);
            $this->assertStringContainsString('UNIT KEGIATAN MAHASISWA', $html);
            $this->assertStringContainsString('UKM TAEKWONDO UAD', $html);
            $this->assertStringContainsString('UNIVERSITAS AHMAD DAHLAN', $html);
            $this->assertStringContainsString('REKAP PRESENSI ANGGOTA', $html);
            $this->assertStringContainsString('Periode: Desember 2026', $html);
            $this->assertStringContainsString('Rifqi Arya Putra', $html);
            $this->assertStringContainsString('221111902', $html);
            $this->assertStringContainsString('Fakultas Teknik', $html);
            $this->assertStringContainsString('Informatika', $html);
            $this->assertStringContainsString('Rabu, 02 Desember 2026', $html);
            $this->assertStringContainsString('Ringkasan Kehadiran', $html);
            $this->assertStringContainsString('Absen 18:30 WIB', $html);
        } finally {
            File::delete($logoPath);
        }
    }

    public function test_pdf_view_shows_empty_message_when_no_attendance(): void
    {
        [$anggota] = $this->anggotaUser('221111903', 'Anggota Kosong');

        $html = view('pdf.rekap-presensi-anggota', [
            'anggota' => $anggota->loadMissing(['fakultas', 'programStudi']),
            'absensi' => collect(),
            'ringkasan' => ['hadir' => 0, 'izin' => 0, 'sakit' => 0, 'alfa' => 0],
            'settings' => PengaturanProfil::instance(),
            'periode' => Carbon::parse('2026-12-01'),
            'periodeLabel' => 'Desember 2026',
        ])->render();

        $this->assertStringContainsString('Tidak ada data presensi pada periode ini.', $html);
    }
}
