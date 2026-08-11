<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use FilesystemIterator;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ZipArchive;

class BackupController extends Controller
{
    private const MAX_BACKUPS = 100;

    public function download(string $file)
    {
        $fileName = $this->sanitizeBackupName($file);
        $relativePath = "backups/{$fileName}";

        if (! Storage::disk('local')->exists($relativePath)) {
            abort(404, 'Backup file not found.');
        }

        return response()->download($this->absoluteStoragePath($relativePath), $fileName);
    }

    public function downloadBackupZip()
    {
        [$storagePath, $zipFileName] = $this->generateAndStoreBackup();

        return response()->download($this->absoluteStoragePath($storagePath), $zipFileName);
    }

    public function backupNow()
    {
        [$storagePath, $zipFileName] = $this->generateAndStoreBackup();

        return response()->json([
            'success' => true,
            'filename' => $zipFileName,
            'path' => $storagePath,
            'download_url' => route('backups.download', ['file' => $zipFileName], false),
            'generated_at' => now()->toIso8601String(),
        ]);
    }

    public function automation(Request $request)
    {
        $this->guardAutomationToken($request);

        [$storagePath, $zipFileName] = $this->generateAndStoreBackup();

        return response()->json([
            'success' => true,
            'filename' => $zipFileName,
            'path' => $storagePath,
            'download_url' => route('backups.download', ['file' => $zipFileName], false),
            'generated_at' => now()->toIso8601String(),
        ]);
    }

    public function listBackups()
    {
        $disk = Storage::disk('local');
        if (! $disk->exists('backups')) {
            return response()->json(['files' => []]);
        }

        $files = collect($disk->files('backups'))
            ->filter(fn ($path) => Str::endsWith($path, '.zip'))
            ->map(function ($path) use ($disk) {
                $name = basename($path);
                $size = $disk->size($path);
                $modified = $disk->lastModified($path);

                return [
                    'name' => $name,
                    'size' => $size,
                    'size_human' => $this->formatBytes($size),
                    'last_modified' => Carbon::createFromTimestamp($modified)->toIso8601String(),
                    'download_url' => route('backups.download', ['file' => $name]),
                ];
            })
            ->sortByDesc('last_modified')
            ->values();

        return response()->json(['files' => $files]);
    }

    public function deleteBackup(string $file)
    {
        $fileName = $this->sanitizeBackupName($file);
        $path = "backups/{$fileName}";
        $disk = Storage::disk('local');

        if (! $disk->exists($path)) {
            abort(404, 'Backup file not found.');
        }

        $disk->delete($path);

        return response()->json(['success' => true]);
    }

    protected function guardAutomationToken(Request $request): void
    {
        $expected = (string) env('STOCKFLOWPOS_TOKEN');
        $provided = (string) ($request->header('X-StockFlowPOS-Token') ?? $request->query('token'));

        if (empty($expected) || empty($provided) || ! hash_equals($expected, $provided)) {
            abort(403, 'Invalid automation token.');
        }
    }

    /**
     * Generate a database backup ZIP and return [temporary_path, filename].
     */
    protected function createBackupZip(): array
    {
        $dbName = env('DB_DATABASE');
        $tables = DB::select('SHOW TABLES');
        $tableKey = 'Tables_in_'.$dbName;

        $sql = '';

        foreach ($tables as $table) {
            $tableName = $table->$tableKey;

            $sql .= "DROP TABLE IF EXISTS `{$tableName}`;\n";

            $createTable = DB::select("SHOW CREATE TABLE `{$tableName}`");
            $sql .= $createTable[0]->{'Create Table'}.";\n\n";

            $rows = DB::table($tableName)->get();
            foreach ($rows as $row) {
                $row = (array) $row;
                $columns = implode('`,`', array_keys($row));
                $values = implode("','", array_map(static fn ($value) => addslashes($value), $row));
                $sql .= "INSERT INTO `{$tableName}` (`{$columns}`) VALUES ('{$values}');\n";
            }
            $sql .= "\n\n";
        }

        $timestamp = date('Y-m-d_H-i-s');
        $zipFileName = 'StockFlowPOS-backup-'.$timestamp.'.zip';
        $tmpZipPath = storage_path(Str::random(16).'.zip');
        $sqlFileName = 'database-'.$timestamp.'.sql';

        $zip = new ZipArchive;
        if ($zip->open($tmpZipPath, ZipArchive::CREATE) !== true) {
            abort(500, 'Unable to create backup archive.');
        }

        $zip->addFromString($sqlFileName, $sql);

        $uploadsPath = storage_path('app/public/uploads');
        if (is_dir($uploadsPath)) {
            $this->addDirectoryToZip($zip, $uploadsPath, 'uploads');
        }

        $zip->close();

        return [$tmpZipPath, $zipFileName];
    }

    protected function generateAndStoreBackup(): array
    {
        [$tmpZipPath, $zipFileName] = $this->createBackupZip();
        $storagePath = $this->storeBackupFile($tmpZipPath, $zipFileName);

        return [$storagePath, $zipFileName];
    }

    protected function storeBackupFile(string $tmpZipPath, string $zipFileName): string
    {
        $disk = Storage::disk('local');
        $disk->makeDirectory('backups');
        $storagePath = "backups/{$zipFileName}";

        $stream = fopen($tmpZipPath, 'r');
        $disk->put($storagePath, $stream);
        if (is_resource($stream)) {
            fclose($stream);
        }
        @unlink($tmpZipPath);

        $this->enforceBackupLimit($disk);

        return $storagePath;
    }

    protected function enforceBackupLimit(FilesystemAdapter $disk): void
    {
        $files = collect($disk->files('backups'))
            ->filter(fn ($path) => Str::endsWith($path, '.zip'))
            ->sortBy(fn ($path) => $disk->lastModified($path))
            ->values();

        while ($files->count() > self::MAX_BACKUPS) {
            $oldest = $files->shift();
            if ($oldest) {
                $disk->delete($oldest);
            }
        }
    }

    protected function absoluteStoragePath(string $relativePath): string
    {
        return Storage::disk('local')->path($relativePath);
    }

    protected function sanitizeBackupName(string $file): string
    {
        $fileName = basename($file);
        if (! preg_match('/^[A-Za-z0-9._-]+$/', $fileName)) {
            abort(422, 'Invalid backup name.');
        }

        return $fileName;
    }

    protected function formatBytes(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes.' B';
        }

        $units = ['KB', 'MB', 'GB', 'TB'];
        $bytes = $bytes / 1024;
        foreach ($units as $unit) {
            if ($bytes < 1024) {
                return round($bytes, 2).' '.$unit;
            }
            $bytes /= 1024;
        }

        return round($bytes, 2).' PB';
    }

    protected function addDirectoryToZip(ZipArchive $zip, string $directory, string $basePath): void
    {
        $normalizedBase = trim(str_replace('\\', '/', $basePath), '/');
        if ($normalizedBase !== '' && $zip->locateName($normalizedBase.'/') === false) {
            $zip->addEmptyDir($normalizedBase);
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ($iterator as $fileInfo) {
            if ($iterator->getDepth() === 0 && $fileInfo->isDir()) {
                continue;
            }

            $subPath = str_replace('\\', '/', $iterator->getSubPathName());
            if ($subPath === '') {
                $subPath = $fileInfo->getFilename();
            }

            $zipPath = $normalizedBase === '' ? $subPath : $normalizedBase.'/'.$subPath;

            if ($fileInfo->isDir()) {
                if ($zip->locateName($zipPath.'/') === false) {
                    $zip->addEmptyDir($zipPath);
                }

                continue;
            }

            $zip->addFile($fileInfo->getPathname(), $zipPath);
        }
    }

    public function checkBackupSchedule(Request $request)
    {
        $scheduleJson = \App\Models\Setting::where('meta_key', 'backup_schedule')->value('meta_value');
        if (!$scheduleJson) {
            return response()->json(['due' => false]);
        }

        $schedule = json_decode($scheduleJson, true);
        if (!$schedule || empty($schedule['enabled'])) {
            return response()->json(['due' => false]);
        }

        $now = now();
        $time = $schedule['time'] ?? '02:00';
        [$hour, $minute] = explode(':', $time);
        $scheduledTime = $now->copy()->setTime((int)$hour, (int)$minute, 0);

        $lastRun = $schedule['last_run_at'] ? \Carbon\Carbon::parse($schedule['last_run_at']) : null;

        $isDue = false;
        if ($schedule['frequency'] === 'daily') {
            $isDue = !$lastRun || ($lastRun->lt($scheduledTime) && $now->gte($scheduledTime));
        } elseif ($schedule['frequency'] === 'weekly') {
            $dayOfWeek = (int)($schedule['day_of_week'] ?? 1);
            if ($now->dayOfWeek === $dayOfWeek) {
                $isDue = !$lastRun || ($lastRun->lt($scheduledTime) && $now->gte($scheduledTime));
            }
        }

        if ($isDue) {
            try {
                [$storagePath, $zipFileName] = $this->generateAndStoreBackup();

                $schedule['last_run_at'] = $now->toIso8601String();
                \App\Models\Setting::updateOrCreate(
                    ['meta_key' => 'backup_schedule'],
                    ['meta_value' => json_encode($schedule)]
                );

                return response()->json([
                    'due' => true,
                    'filename' => $zipFileName,
                    'path' => $storagePath,
                    'generated_at' => $now->toIso8601String(),
                ]);
            } catch (\Exception $e) {
                return response()->json([
                    'due' => true,
                    'error' => $e->getMessage(),
                ], 500);
            }
        }

        return response()->json(['due' => false]);
    }

    public function updateBackupSchedule(Request $request)
    {
        $request->validate([
            'enabled' => 'boolean',
            'frequency' => 'required|string|in:daily,weekly',
            'time' => 'required|string|regex:/^\d{2}:\d{2}$/',
            'day_of_week' => 'nullable|integer|min:0|max:6',
        ]);

        $schedule = [
            'enabled' => (bool)($request->enabled ?? false),
            'frequency' => $request->frequency,
            'time' => $request->time,
            'day_of_week' => $request->day_of_week ?? 1,
            'last_run_at' => null,
        ];

        \App\Models\Setting::updateOrCreate(
            ['meta_key' => 'backup_schedule'],
            ['meta_value' => json_encode($schedule)]
        );

        return response()->json(['success' => true, 'schedule' => $schedule]);
    }

    public function backupAndClose(Request $request)
    {
        $user = $request->user();
        try {
            [$storagePath, $zipFileName] = $this->generateAndStoreBackup();

            \Illuminate\Support\Facades\Log::info('Exit backup completed', [
                'user_id' => $user?->id,
                'user_name' => $user?->name,
                'filename' => $zipFileName,
                'path' => $storagePath,
            ]);

            \Illuminate\Support\Facades\Log::info('User logged out via exit page', [
                'user_id' => $user?->id,
                'user_name' => $user?->name,
                'email' => $user?->email,
            ]);

            if ($user) {
                \Illuminate\Support\Facades\Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            return response()->json([
                'success' => true,
                'message' => 'Backup completed successfully. You can now close the application.',
                'filename' => $zipFileName,
                'path' => $storagePath,
            ]);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Exit backup failed', [
                'user_id' => $user?->id,
                'user_name' => $user?->name,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Backup failed: ' . $e->getMessage(),
            ], 500);
        }
    }
}
