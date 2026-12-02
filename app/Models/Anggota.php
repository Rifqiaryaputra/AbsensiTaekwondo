<?php

namespace App\Models;

use App\Services\AnggotaService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Anggota extends Model
{
    use HasFactory;

    protected $table = 'anggota';

    public const STATUS_AKTIF = 'aktif';

    public const STATUS_NON_AKTIF = 'non-aktif';

    public const STATUS_ALUMNI = 'alumni';

    protected $fillable = [
        'id_anggota',
        'nama_lengkap',
        'nim',
        'tanggal_lahir',
        'jenis_kelamin',
        'no_whatsapp',
        'foto_dobok',
        'fakultas_id',
        'program_studi_id',
        'no_bpjs',
        'status_anggota',
        'qr_code',
        'qr_svg',
    ];

    protected static function booted(): void
    {
        // Semua jalur pembuatan anggota (form admin, import, registrasi, dsb.)
        // otomatis menyimpan QR SVG permanen di database.
        static::creating(function (Anggota $anggota) {
            if (blank($anggota->qr_svg) && filled($anggota->id_anggota)) {
                $anggota->qr_svg = app(AnggotaService::class)
                    ->generateQrSvg($anggota->id_anggota);
            }
        });
    }

    public static function statusList(): array
    {
        return [
            self::STATUS_AKTIF,
            self::STATUS_NON_AKTIF,
            self::STATUS_ALUMNI,
        ];
    }

    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'date',
        ];
    }

    /**
     * Pastikan kolom qr_svg terisi (lazy-generate sekali saja).
     */
    public function ensureQrSvg(): string
    {
        return app(AnggotaService::class)->ensureQrSvg($this);
    }

    /**
     * QR Code sebagai Data URI, langsung dari kolom qr_svg di database.
     */
    public function qrSvgDataUri(): string
    {
        return app(AnggotaService::class)->qrDataUri($this);
    }

    public function qrDownloadFilename(): string
    {
        return app(AnggotaService::class)->qrFilename($this);
    }

    public function user(): HasOne
    {
        // Selalu kembalikan akun ANGGOTA (bukan akun petugas terpisah yang mungkin dibuat).
        return $this->hasOne(User::class)->where('role', User::ROLE_ANGGOTA);
    }

    public function fakultas(): BelongsTo
    {
        return $this->belongsTo(Fakultas::class);
    }

    public function programStudi(): BelongsTo
    {
        return $this->belongsTo(ProgramStudi::class);
    }

    public function absensi(): HasMany
    {
        return $this->hasMany(Absensi::class);
    }

    public function izinSakit(): HasMany
    {
        return $this->hasMany(IzinSakit::class);
    }
}
