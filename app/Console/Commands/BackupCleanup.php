<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class BackupCleanup extends Command
{
    protected $signature = 'backup:cleanup';
    protected $description = 'Remove backup files older than 30 days';

    public function handle(): void
    {
        $backupDir = storage_path('app/backups');
        if (!File::exists($backupDir)) {
            return;
        }

        $files = File::files($backupDir);
        $cutoff = Carbon::now()->subDays(30);

        foreach ($files as $file) {
            if ($file->getMTime() < $cutoff->timestamp) {
                File::delete($file->getPathname());
                $this->info('Deleted old backup: ' . $file->getFilename());
            }
        }

        $this->info('Backup cleanup completed.');
    }
}
