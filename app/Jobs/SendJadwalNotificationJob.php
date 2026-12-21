<?php

namespace App\Jobs;

use App\Models\JadwalUjiKelayakan;
use App\Models\JadwalUjian;
use App\Services\JadwalNotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class SendJadwalNotificationJob implements ShouldQueue
{
    use Queueable;

    public string $type;
    public int $jadwalId;
    public bool $isUpdate;

    /**
     * Create a new job instance.
     */
    public function __construct(string $type, int $jadwalId, bool $isUpdate = false)
    {
        $this->type = $type;
        $this->jadwalId = $jadwalId;
        $this->isUpdate = $isUpdate;
    }

    /**
     * Execute the job.
     */
    public function handle(JadwalNotificationService $service): void
    {
        try {
            if ($this->type === 'uji_kelayakan') {
                $jadwal = JadwalUjiKelayakan::find($this->jadwalId);
                if ($jadwal) {
                    $service->sendUjiKelayakanNotification($jadwal, $this->isUpdate);
                }
            } elseif ($this->type === 'ujian_ta') {
                $jadwal = JadwalUjian::find($this->jadwalId);
                if ($jadwal) {
                    $service->sendUjianTANotification($jadwal, $this->isUpdate);
                }
            }
        } catch (\Throwable $e) {
            Log::error("Failed executing SendJadwalNotificationJob for {$this->type} #{$this->jadwalId}: " . $e->getMessage());
        }
    }
}
