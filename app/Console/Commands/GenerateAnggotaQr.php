<?php

namespace App\Console\Commands;

use App\Models\Anggota;
use App\Services\AnggotaService;
use Illuminate\Console\Command;

class GenerateAnggotaQr extends Command
{
    protected $signature = 'anggota:generate-qr
                            {--force : Generate ulang dan timpa qr_svg yang sudah ada}';

    protected $description = 'Generate dan simpan QR SVG permanen ke database untuk seluruh anggota';

    public function handle(AnggotaService $service): int
    {
        $force = (bool) $this->option('force');

        $query = Anggota::query();

        if (! $force) {
            $query->where(function ($query) {
                $query->whereNull('qr_svg')->orWhere('qr_svg', '');
            });
        }

        $total = (clone $query)->count();

        if ($total === 0) {
            $this->info('Semua anggota sudah memiliki QR Code di database.');

            return self::SUCCESS;
        }

        $processed = 0;

        $query->chunkById(100, function ($members) use ($service, $force, &$processed) {
            foreach ($members as $anggota) {
                $service->storeQrSvg($anggota, $force);
                $processed++;
            }
        });

        $this->info("QR Code berhasil dibuat dan disimpan untuk {$processed} anggota.");

        return self::SUCCESS;
    }
}
