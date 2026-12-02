<?php

namespace Tests\Feature;

use App\Livewire\DaftarAnggota;
use App\Models\Anggota;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;
use Tests\Concerns\SeedsFakultasProdi;
use Tests\TestCase;

class AnggotaQrCodeTest extends TestCase
{
    use RefreshDatabase;
    use SeedsFakultasProdi;

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_ADMIN]);
    }

    private function buatAnggota(string $nim = '220011701', string $nama = 'Anggota QR'): array
    {
        [$fakultas, $prodi] = $this->fakultasProdi('Matematika dan Ilmu Pengetahuan Alam (FMIPA)', 'Matematika');

        $anggota = Anggota::create([
            'id_anggota' => 'TKD'.substr($nim, 0, 2).'-'.substr($nim, -3),
            'nama_lengkap' => $nama,
            'nim' => $nim,
            'tanggal_lahir' => '2003-01-01',
            'jenis_kelamin' => 'L',
            'no_whatsapp' => '6281234567890',
            'fakultas_id' => $fakultas->id,
            'program_studi_id' => $prodi->id,
            'qr_code' => 'qr-codes/file-lama-tidak-ada.svg',
        ]);

        $user = User::factory()->create([
            'role' => User::ROLE_ANGGOTA,
            'anggota_id' => $anggota->id,
        ]);

        return [$anggota, $user];
    }

    public function test_anggota_baru_otomatis_punya_qr_svg_di_database(): void
    {
        $this->actingAs($this->admin());
        [$fakultas, $prodi] = $this->fakultasProdi('Hukum', 'Hukum');

        Livewire::test(DaftarAnggota::class)
            ->set('nama', 'Anggota Qr Baru')
            ->set('nim', '2200117021')
            ->set('tglLahir', '2003-05-15')
            ->set('jk', 'L')
            ->set('wa', '6281234567890')
            ->set('fakultas_id', (string) $fakultas->id)
            ->set('program_studi_id', (string) $prodi->id)
            ->call('save')
            ->assertHasNoErrors();

        $anggota = Anggota::where('nim', '2200117021')->firstOrFail();

        $this->assertNotNull($anggota->qr_svg);
        $this->assertStringContainsString('<svg', $anggota->qr_svg);

        // QR payload harus sama dengan yang dicari scanner: id_anggota.
        $this->assertStringStartsWith('TKD22-', $anggota->id_anggota);

        if (File::exists(public_path($anggota->qr_code))) {
            File::delete(public_path($anggota->qr_code));
        }
    }

    public function test_command_mengisi_qr_kosong_tanpa_menimpa_yang_sudah_ada(): void
    {
        $lama = '<svg data-marker="qr-lama">lama</svg>';

        $anggotaLama = Anggota::create([
            'id_anggota' => 'TKD22-801',
            'nama_lengkap' => 'Sudah Punya QR',
            'nim' => '2200188010',
            'tanggal_lahir' => '2003-01-01',
            'jenis_kelamin' => 'L',
            'no_whatsapp' => '6281234567890',
            'qr_code' => 'qr-codes/test.svg',
            'qr_svg' => $lama,
        ]);

        [$anggotaKosong] = $this->buatAnggota('2200188020', 'Belum Punya QR');
        $anggotaKosong->forceFill(['qr_svg' => null])->saveQuietly();

        $this->artisan('anggota:generate-qr')
            ->expectsOutputToContain('QR Code berhasil dibuat')
            ->assertExitCode(0);

        $anggotaLama->refresh();
        $anggotaKosong->refresh();

        $this->assertSame($lama, $anggotaLama->qr_svg);
        $this->assertNotNull($anggotaKosong->qr_svg);
        $this->assertStringContainsString('<svg', $anggotaKosong->qr_svg);

        // --force menimpa QR lama.
        $this->artisan('anggota:generate-qr', ['--force' => true])
            ->assertExitCode(0);

        $anggotaLama->refresh();
        $this->assertNotSame($lama, $anggotaLama->qr_svg);
        $this->assertStringContainsString('<svg', $anggotaLama->qr_svg);
    }

    public function test_dashboard_anggota_dan_admin_menampilkan_qr_dari_database_tanpa_folder_fisik(): void
    {
        [$anggota, $user] = $this->buatAnggota('2200188030', 'Tampil QR');

        // Simulasikan deploy shared hosting: seluruh folder QR fisik hilang.
        // Folder asli dipindahkan sementara lalu dikembalikan di finally.
        $qrDir = public_path('qr-codes');
        $backupDir = storage_path('app/qr-codes-backup-test');
        $hadQrDir = File::isDirectory($qrDir);

        if ($hadQrDir) {
            File::moveDirectory($qrDir, $backupDir);
        }

        try {
            $this->assertFalse(File::exists(public_path($anggota->qr_code)));

            $this->actingAs($user)
                ->get(route('anggota.dashboard'))
                ->assertOk()
                ->assertSee(route('qr-code.show', $anggota), false);

            $qrResponse = $this->get(route('qr-code.show', $anggota));
            $qrResponse->assertOk();
            $qrResponse->assertHeader('Content-Type', 'image/svg+xml');
            $qrResponse->assertSee('<svg', false);

            $this->actingAs($this->admin());

            $this->get(route('anggota.index'))->assertOk();

            Livewire::test(DaftarAnggota::class)
                ->call('openView', $anggota->id)
                ->assertSeeHtml('src="'.route('qr-code.show', $anggota).'"')
                ->assertSeeHtml('href="'.route('qr-code.download', $anggota).'"')
                ->assertSee('Download QR');
        } finally {
            if ($hadQrDir) {
                File::moveDirectory($backupDir, $qrDir);
            }
        }
    }

    public function test_download_qr_anggota_dan_admin_membaca_dari_database(): void
    {
        [$anggota, $user] = $this->buatAnggota('2200188040', 'Unduh QR');

        $this->actingAs($user);

        $response = $this->get(route('anggota.download.qr'));
        $response->assertOk();
        $response->assertHeader('Content-Type', 'image/svg+xml');
        $this->assertStringContainsString('QR_'.$anggota->id_anggota, $response->headers->get('Content-Disposition'));
        $response->assertSee('<svg', false);

        $this->actingAs($this->admin());

        $adminResponse = $this->get(route('qr-code.download', $anggota));
        $adminResponse->assertOk();
        $adminResponse->assertHeader('Content-Type', 'image/svg+xml');
        $this->assertStringContainsString('Unduh_QR.svg', $adminResponse->headers->get('Content-Disposition'));
        $adminResponse->assertSee('<svg', false);
    }
}
