<?php

namespace App\Console\Commands;

use App\Services\BackupService;
use App\Support\AuditLogger;
use Illuminate\Console\Command;
use RuntimeException;

class BackupCommand extends Command
{
    protected $signature = 'app:backup';

    protected $description = 'Backup database dan file desain pesanan ke storage/app/backups (menyimpan 7 backup terakhir)';

    public function handle(BackupService $backups): int
    {
        try {
            $result = $backups->create();
        } catch (RuntimeException $exception) {
            AuditLogger::record('ops.backup_failed', [
                'reason' => $exception->getMessage(),
            ], 'error');

            $this->components->error('Backup gagal: '.$exception->getMessage());

            return self::FAILURE;
        }

        AuditLogger::record('ops.backup_completed', [
            'database_file' => basename($result['database']),
            'files_archive' => $result['files'] ? basename($result['files']) : null,
            'pruned_count' => count($result['deleted']),
        ]);

        $this->components->info('Backup selesai.');
        $this->components->twoColumnDetail('Database', basename($result['database']));
        $this->components->twoColumnDetail('File desain', $result['files'] ? basename($result['files']) : 'Belum ada file desain, zip tidak dibuat');
        $this->components->twoColumnDetail('Folder', $backups->directory());

        if ($result['deleted'] !== []) {
            $this->components->twoColumnDetail('Backup lama dihapus', implode(', ', $result['deleted']));
        }

        return self::SUCCESS;
    }
}
