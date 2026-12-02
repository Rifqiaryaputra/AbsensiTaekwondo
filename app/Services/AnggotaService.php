<?php

namespace App\Services;

use App\Models\Anggota;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class AnggotaService
{
    public const QR_DIR = 'qr-codes';

    public const FOTO_DIR = 'dobok-photos';

    /**
     * Generate ID Anggota berformat TKD{angkatan}-{nomor urut}, nomor urut reset per angkatan.
     */
    public function generateIdAnggota(string $nim): string
    {
        if (strlen($nim) < 2) {
            throw new \InvalidArgumentException('NIM tidak valid untuk generate ID Anggota.');
        }

        $angkatan = substr($nim, 0, 2);
        $prefix = 'TKD'.$angkatan.'-';

        $lastAnggota = Anggota::query()
            ->where('id_anggota', 'LIKE', $prefix.'%')
            ->orderBy('id_anggota', 'desc')
            ->first();

        $nextNumber = 1;
        if ($lastAnggota) {
            $nextNumber = ((int) substr($lastAnggota->id_anggota, -3)) + 1;
        }

        return $prefix.sprintf('%03d', $nextNumber);
    }

    /**
     * Generate QR Code (SVG) berbasis ID Anggota dan simpan di public/qr-codes.
     * Format SVG dipakai agar tidak bergantung pada ekstensi Imagick/GD.
     * Dipertahankan untuk kompatibilitas kode lama; sumber tampilan utama kini kolom qr_svg.
     *
     * @return string path relatif (mis. qr-codes/TKD22-001.svg)
     */
    public function generateQrCode(string $idAnggota): string
    {
        $dir = public_path(self::QR_DIR);
        File::ensureDirectoryExists($dir);

        $filename = $idAnggota.'.svg';
        QrCode::format('svg')
            ->size(300)
            ->margin(1)
            ->generate($idAnggota, $dir.DIRECTORY_SEPARATOR.$filename);

        return self::QR_DIR.'/'.$filename;
    }

    /**
     * Generate string SVG QR Code dengan payload yang sama persis seperti
     * yang dibaca scanner AbsensiScan: id_anggota (contoh TKD22-001).
     */
    public function generateQrSvg(string $idAnggota): string
    {
        return (string) QrCode::format('svg')
            ->size(300)
            ->margin(1)
            ->generate($idAnggota);
    }

    /**
     * Simpan / pastikan qr_svg tersedia di database.
     * Jika sudah ada dan $force=false, data lama dipakai tanpa generate ulang.
     */
    public function storeQrSvg(Anggota $anggota, bool $force = false): string
    {
        if (! $force && filled($anggota->qr_svg)) {
            return $anggota->qr_svg;
        }

        $svg = $this->generateQrSvg($anggota->id_anggota);

        // saveQuietly agar proses backfill tidak memicu event model lain.
        $anggota->forceFill(['qr_svg' => $svg])->saveQuietly();

        return $svg;
    }

    /**
     * Lazy-generate QR hanya bila kolom database masih kosong.
     */
    public function ensureQrSvg(Anggota $anggota): string
    {
        return $this->storeQrSvg($anggota);
    }

    /**
     * Data URI siap pakai untuk <img src="..."> tanpa file fisik.
     */
    public function qrDataUri(Anggota $anggota): string
    {
        return 'data:image/svg+xml;base64,'.base64_encode($this->ensureQrSvg($anggota));
    }

    /**
     * Nama file unduhan QR yang rapi dan aman untuk filesystem.
     */
    public function qrFilename(Anggota $anggota): string
    {
        $nama = preg_replace('/[^A-Za-z0-9]+/', '_', Str::ascii($anggota->nama_lengkap ?? 'Anggota'));
        $nama = trim((string) $nama, '_') ?: 'Anggota';

        return 'QR_'.$anggota->id_anggota.'_'.$nama.'.svg';
    }

    /**
     * Auto-provisioning akun login anggota: email {nim}@webmail.uad.ac.id,
     * password default = NIM (ter-hash), role anggota.
     */
    public function createUser(Anggota $anggota): User
    {
        return User::create([
            'name' => $anggota->nama_lengkap,
            'email' => $anggota->nim.'@webmail.uad.ac.id',
            'password' => Hash::make($anggota->nim),
            'role' => User::ROLE_ANGGOTA,
            'anggota_id' => $anggota->id,
            'force_password_change' => true,
        ]);
    }

    /**
     * Simpan foto dobok ke public/dobok-photos.
     *
     * @return string|null path relatif atau null jika tidak ada file
     */
    public function storeFotoDobok(UploadedFile $file, string $idAnggota): string
    {
        $dir = public_path(self::FOTO_DIR);
        File::ensureDirectoryExists($dir);

        $extension = $file->getClientOriginalExtension() ?: 'jpg';
        $filename = $idAnggota.'.'.$extension;
        File::copy($file->getRealPath(), $dir.DIRECTORY_SEPARATOR.$filename);

        return self::FOTO_DIR.'/'.$filename;
    }

    /**
     * Hapus file (QR/foto) dari public jika ada.
     */
    public function deleteFile(string $relativePath): void
    {
        $full = public_path($relativePath);
        if (File::exists($full)) {
            File::delete($full);
        }
    }
}
