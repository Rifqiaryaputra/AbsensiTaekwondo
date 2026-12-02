<?php

namespace App\Http\Controllers;

use App\Models\Anggota;
use App\Services\AnggotaService;

class AnggotaDashboardController extends Controller
{
    public function index()
    {
        return view('anggota.dashboard');
    }

    /**
     * Render QR Code anggota langsung dari kolom qr_svg di database.
     */
    public function showQr(Anggota $anggota, AnggotaService $service)
    {
        return response($service->ensureQrSvg($anggota), 200, [
            'Content-Type' => 'image/svg+xml',
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }

    /**
     * Unduh QR Code anggota tertentu (dipakai dashboard admin/petugas).
     */
    public function downloadMemberQr(Anggota $anggota, AnggotaService $service)
    {
        $svg = $service->ensureQrSvg($anggota);
        $filename = $service->qrFilename($anggota);

        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    /**
     * Unduh QR Code keanggotaan member yang login (hanya QR, tanpa kartu).
     */
    public function downloadQR(AnggotaService $service)
    {
        $anggota = auth()->user()?->anggota;

        abort_unless($anggota, 404);

        $svg = $service->ensureQrSvg($anggota);
        $filename = $service->qrFilename($anggota);

        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }
}
