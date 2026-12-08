<?php

namespace App\Console\Commands;

use App\Models\LaporanEditor;
use App\Models\User;
use Illuminate\Console\Command;

class GenerateLaporanEditorMinggu extends Command
{
    protected $signature = 'editor:laporan-minggu';
    protected $description = 'Membuat laporan editor setiap hari Minggu';

    public function handle()
    {
        $today = today('Asia/Jakarta');

        if (!$today->isSunday()) {
            $this->warn('Hari ini bukan hari Minggu.');
            return Command::SUCCESS;
        }

        $users = User::where('platform', 'meta')
            ->where('role', 'editor')
            ->where('aktif', 1)
            ->get();

        foreach ($users as $user) {
            $exists = LaporanEditor::where('user_id', $user->id)
                ->whereDate('created_at', $today)
                ->exists();

            if (!$exists) {
                LaporanEditor::create([
                    'user_id' => $user->id,
                    'terselesaikan' => 0,
                ]);
            }
        }

        $this->info('Laporan editor hari Minggu berhasil dibuat.');

        return Command::SUCCESS;
    }
}
