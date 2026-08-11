<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use ZipArchive;

class BackupFiles extends Command
{
    protected $signature = 'backup:files';
    protected $description = 'Create a zip backup of important application files';

    public function handle(): void
    {
        $backupDir = storage_path('app/backups');
        if (!File::exists($backupDir)) {
            File::makeDirectory($backupDir, 0755, true);
        }

        $backupPath = $backupDir . '/files_' . date('Y-m-d_His') . '.zip';
        $zip = new ZipArchive();

        if ($zip->open($backupPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            $this->error('Failed to create zip archive.');
            return;
        }

        $backupPaths = [
            storage_path('app/media') => 'media',
            storage_path('app/backups') => 'database_backups',
            public_path('uploads') => 'uploads',
        ];

        foreach ($backupPaths as $sourcePath => $zipPath) {
            if (!File::exists($sourcePath)) {
                continue;
            }

            $files = File::allFiles($sourcePath);
            foreach ($files as $file) {
                $relativePath = str_replace(dirname($sourcePath) . DIRECTORY_SEPARATOR, '', $file->getRealPath());
                $zip->addFile($file->getRealPath(), $zipPath . '/' . $relativePath);
            }
        }

        $zip->close();

        if (File::exists($backupPath) && File::size($backupPath) > 0) {
            $this->info('File backup created: ' . $backupPath);
        } else {
            $this->error('File backup failed.');
        }
    }
}
