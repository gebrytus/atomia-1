<?php

declare(strict_types=1);

namespace App\Http\Controllers\API;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Resources\PayloadResource;
use App\Services\Demo\DemoSimulatorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;

class DemoSimulatorController extends Controller
{
    /**
     * Inisialisasi DemoSimulatorController dengan DemoSimulatorService.
     */
    public function __construct(
        private readonly DemoSimulatorService $simulator,
    ) {}

    /**
     * Menampilkan status snapshot simulasi demo terkini.
     */
    public function state(): JsonResponse
    {
        try {
            return ResponseHelper::success(
                data: new PayloadResource($this->simulator->getState()),
                message: 'Status simulator demo berhasil diambil.',
            );
        } catch (\Throwable $exception) {
            Log::error('DemoSimulatorController@state', ['exception' => $exception]);

            return ResponseHelper::error(message: 'Gagal mengambil status simulator.', statusCode: 500);
        }
    }

    /**
     * Menjalankan simulasi 04:00 WIB (Auto-Dispatch + Sync Git + Briefing).
     */
    public function simulate0400(): JsonResponse
    {
        try {
            return ResponseHelper::success(
                data: new PayloadResource($this->simulator->simulateMorning0400()),
                message: 'Simulasi 04:00 WIB selesai: tugas dibagikan dan briefing terkirim.',
            );
        } catch (\Throwable $exception) {
            Log::error('DemoSimulatorController@simulate0400', ['exception' => $exception]);

            return ResponseHelper::error(message: 'Gagal menjalankan simulasi 04:00 WIB.', statusCode: 500);
        }
    }

    /**
     * Menjalankan simulasi webhook Pull Request GitHub (Auto-Evidence).
     */
    public function simulateGitPr(): JsonResponse
    {
        try {
            return ResponseHelper::success(
                data: new PayloadResource($this->simulator->simulateGitHubPullRequest()),
                message: 'Simulasi Pull Request GitHub selesai: bukti diff otomatis terlampir.',
            );
        } catch (\Throwable $exception) {
            Log::error('DemoSimulatorController@simulateGitPr', ['exception' => $exception]);

            return ResponseHelper::error(message: 'Gagal menjalankan simulasi Pull Request GitHub.', statusCode: 500);
        }
    }

    /**
     * Menjalankan simulasi selesai cepat pukul 12:00 WIB (Audit Lulus + Unlock Pull-Ahead).
     */
    public function simulate1200(): JsonResponse
    {
        try {
            return ResponseHelper::success(
                data: new PayloadResource($this->simulator->simulateEarlyFinish1200()),
                message: 'Simulasi 12:00 WIB selesai: tugas lulus audit dan tugas besok terbuka bebas penalti.',
            );
        } catch (\Throwable $exception) {
            Log::error('DemoSimulatorController@simulate1200', ['exception' => $exception]);

            return ResponseHelper::error(message: 'Gagal menjalankan simulasi 12:00 WIB.', statusCode: 500);
        }
    }

    /**
     * Menjalankan simulasi evaluasi tenggat 17:00 WIB (0 Penalti Pull-Ahead & Eskalasi HRD).
     */
    public function simulate1700(): JsonResponse
    {
        try {
            return ResponseHelper::success(
                data: new PayloadResource($this->simulator->simulateEvening1700()),
                message: 'Simulasi 17:00 WIB selesai: tugas lebih awal aman 0 penalti, tugas wajib terlewat masuk antrean HRD.',
            );
        } catch (\Throwable $exception) {
            Log::error('DemoSimulatorController@simulate1700', ['exception' => $exception]);

            return ResponseHelper::error(message: 'Gagal menjalankan simulasi 17:00 WIB.', statusCode: 500);
        }
    }

    /**
     * Menjalankan simulasi pemindaian burnout dan rekomendasi pindah tugas Analyst Agent.
     */
    public function simulateBurnout(): JsonResponse
    {
        try {
            return ResponseHelper::success(
                data: new PayloadResource($this->simulator->simulateBurnoutScan()),
                message: 'Simulasi pemindaian beban kerja selesai dijalankan.',
            );
        } catch (\Throwable $exception) {
            Log::error('DemoSimulatorController@simulateBurnout', ['exception' => $exception]);

            return ResponseHelper::error(message: 'Gagal menjalankan simulasi beban kerja.', statusCode: 500);
        }
    }

    /**
     * Mengembalikan seluruh data simulasi demo ke titik awal proyek 30 hari.
     */
    public function reset(): JsonResponse
    {
        try {
            return ResponseHelper::success(
                data: new PayloadResource($this->simulator->resetDemo()),
                message: 'Data simulasi demo berhasil direset ke kondisi awal.',
            );
        } catch (\Throwable $exception) {
            Log::error('DemoSimulatorController@reset', ['exception' => $exception]);

            return ResponseHelper::error(message: 'Gagal mereset data simulasi demo.', statusCode: 500);
        }
    }
}
