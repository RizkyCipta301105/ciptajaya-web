<?php

namespace App\Console\Commands;

use App\Services\BackupService;
use App\Support\AuditLogger;
use Illuminate\Console\Command;
use RuntimeException;

class RestoreCommand extends Command
{
    protected $signature = 'app:restore
        {file : Nama file backup di storage/app/backups (.sql, .sqlite, atau -file-desain.zip), atau path lengkapnya}
        {--database-only : Pulihkan database saja, file desain tidak disentuh}
        {--force : Jalankan tanpa pertanyaan konfirmasi}';

    protected $description = 'Pulihkan database dan file desain pesanan dari hasil app:backup';

    public function handle(BackupService $backups): int
    {
        $file = (string) $this->argument('file');

        if (! $this->option('force')
            && ! $this->confirm("Isi database sekarang akan diganti dengan backup [{$file}]. Lanjutkan?")) {
            $this->components->warn('Restore dibatalkan, tidak ada yang diubah.');

            return self::FAILURE;
        }

        try {
            $result = $backups->restore($file, withFiles: ! $this->option('database-only'));
        } catch (RuntimeException $exception) {
            AuditLogger::record('ops.restore_failed', [
                'file' => basename($file),
                'reason' => $exception->getMessage(),
            ], 'error');

            $this->components->error('Restore gagal: '.$exception->getMessage());
            $this->listAvailable($backups);

            return self::FAILURE;
        }

        AuditLogger::record('ops.restore_completed', [
            'database_file' => $result['database'] ? basename($result['database']) : null,
            'files_archive' => $result['files'] ? basename($result['files']) : null,
            'database_only' => (bool) $this->option('database-only'),
        ]);

        $this->components->info('Restore selesai.');
        $this->components->twoColumnDetail('Database', $result['database'] ? basename($result['database']) : 'Tidak diubah');
        $this->components->twoColumnDetail('File desain', $result['files'] ? basename($result['files']) : 'Tidak diubah');

        if ($result['database']) {
            $this->line('  Kalau kode sekarang lebih baru dari backup, jalankan php artisan migrate.');
        }

        return self::SUCCESS;
    }

    private function listAvailable(BackupService $backups): void
    {
        $available = $backups->available();

        if ($available === []) {
            $this->line('  Belum ada backup di '.$backups->directory().'. Buat dulu dengan php artisan app:backup.');

            return;
        }

        $this->line('  Backup yang tersedia (terbaru dulu):');
        foreach ($available as $name) {
            $this->line("  - {$name}");
        }
    }
}
