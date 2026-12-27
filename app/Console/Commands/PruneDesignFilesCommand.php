<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Models\OrderItem;
use App\Support\AuditLogger;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class PruneDesignFilesCommand extends Command
{
    protected $signature = 'orders:prune-design-files
        {--days=30 : Jumlah hari retensi setelah pesanan selesai atau dibatalkan}
        {--dry-run : Tampilkan file yang akan dihapus tanpa menghapus}';

    protected $description = 'Hapus file desain milik pesanan selesai atau dibatalkan yang sudah melewati masa retensi.';

    public function handle(): int
    {
        $days = (int) $this->option('days');
        if ($days < 1) {
            $this->error('Nilai --days harus minimal 1 hari.');

            return self::FAILURE;
        }

        $dryRun = (bool) $this->option('dry-run');
        $cutoff = now()->subDays($days);
        $diskName = (string) config('backup.files.disk', 'local');
        $baseDir = trim((string) config('backup.files.directory', 'design-files/orders'), '/');
        $disk = Storage::disk($diskName);

        $items = OrderItem::query()
            ->whereNotNull('design_file_path')
            ->where('design_file_path', '!=', '')
            ->whereHas('order', function ($query) use ($cutoff): void {
                $query->whereIn('status', [Order::STATUS_COMPLETED, Order::STATUS_CANCELLED])
                    ->where('updated_at', '<=', $cutoff);
            })
            ->with('order:id,order_number,status,updated_at')
            ->orderBy('id')
            ->get();

        if ($items->isEmpty()) {
            $this->info("Tidak ada file desain yang melewati retensi {$days} hari.");

            return self::SUCCESS;
        }

        $deletedFiles = 0;
        $updatedItems = 0;
        $directoriesToCheck = [];

        foreach ($items as $item) {
            $path = (string) $item->design_file_path;
            $exists = $disk->exists($path);

            if ($dryRun) {
                $status = $exists ? 'akan dihapus' : 'file sudah tidak ada di disk';
                $this->line("[dry-run] {$item->order?->order_number} | {$path} ({$status})");

                continue;
            }

            if ($exists && $disk->delete($path)) {
                $deletedFiles++;
            }

            $item->forceFill(['design_file_path' => null])->save();
            $updatedItems++;

            $dir = trim(dirname($path), '/');
            if ($dir !== '.' && str_starts_with($dir, $baseDir.'/')) {
                $directoriesToCheck[$dir] = true;
            }
        }

        if ($dryRun) {
            $this->info("[dry-run] Ditemukan {$items->count()} item dengan file desain melewati retensi {$days} hari.");

            return self::SUCCESS;
        }

        $deletedDirs = 0;
        foreach (array_keys($directoriesToCheck) as $dir) {
            if ($disk->directoryExists($dir) && $disk->allFiles($dir) === []) {
                $disk->deleteDirectory($dir);
                $deletedDirs++;
            }
        }

        $this->info("Selesai: {$deletedFiles} file dihapus, {$updatedItems} item diperbarui, {$deletedDirs} folder kosong dibersihkan.");

        AuditLogger::record('ops.design_files_pruned', [
            'days' => $days,
            'deleted_files' => $deletedFiles,
            'updated_items' => $updatedItems,
            'deleted_dirs' => $deletedDirs,
        ]);

        return self::SUCCESS;
    }
}
