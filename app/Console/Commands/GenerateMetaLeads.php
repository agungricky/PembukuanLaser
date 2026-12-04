<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\Meta\LeadService;
use Throwable;

class GenerateMetaLeads extends Command
{
    protected $signature = 'meta:generate-leads';

    protected $description = 'Generate data harian lead seluruh CS META aktif';

    public function handle(LeadService $leadService): int
    {
        $tanggal = now('Asia/Jakarta')->toDateString();

        $this->info('Generate Lead META');
        $this->info('Tanggal: ' . $tanggal);

        try {

            $jumlah = $leadService->generateDaily();

            if ($jumlah > 0) {

                $this->info(
                    "Berhasil membuat {$jumlah} data lead baru."
                );

            } else {

                $this->info(
                    'Tidak ada data lead baru yang perlu dibuat.'
                );

            }

            return self::SUCCESS;

        } catch (Throwable $e) {

            report($e);

            $this->error(
                'Gagal generate lead: ' . $e->getMessage()
            );

            return self::FAILURE;
        }
    }
}
