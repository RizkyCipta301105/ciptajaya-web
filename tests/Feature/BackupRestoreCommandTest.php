<?php

namespace Tests\Feature;

use App\Models\Category;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;
use ZipArchive;

/**
 * app:backup dan app:restore memakai database SQLite berbentuk file di folder sementara,
 * supaya folder backup asli di storage/app/backups tidak tersentuh.
 */
class BackupRestoreCommandTest extends TestCase
{
    private string $workDir;

    private string $backupDir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->workDir = storage_path('framework/testing/backup-'.Str::random(8));
        $this->backupDir = $this->workDir.'/backups';
        File::ensureDirectoryExists($this->workDir);

        $database = $this->workDir.'/database.sqlite';
        touch($database);

        config([
            'backup.path' => $this->backupDir,
            'backup.keep' => 7,
            'database.connections.sqlite.database' => $database,
        ]);
        DB::purge('sqlite');

        Storage::fake('local');
        Artisan::call('migrate', ['--force' => true]);
    }

    protected function tearDown(): void
    {
        DB::disconnect();
        File::deleteDirectory($this->workDir);

        parent::tearDown();
    }

    public function test_backup_copies_the_database_and_zips_design_files(): void
    {
        Category::factory()->count(2)->create();
        Storage::disk('local')->put('design-files/orders/CJP-0001/desain.pdf', 'isi pdf');

        $this->artisan('app:backup')
            ->expectsOutputToContain('Backup selesai')
            ->assertSuccessful();

        $sqlite = File::glob($this->backupDir.'/*.sqlite');
        $zips = File::glob($this->backupDir.'/*-file-desain.zip');
        $this->assertCount(1, $sqlite);
        $this->assertCount(1, $zips);
        $this->assertMatchesRegularExpression('/\d{4}-\d{2}-\d{2}_\d{6}\.sqlite$/', $sqlite[0]);

        $zip = new ZipArchive;
        $zip->open($zips[0]);
        $this->assertSame('isi pdf', $zip->getFromName('design-files/orders/CJP-0001/desain.pdf'));
        $zip->close();
    }

    public function test_backup_without_design_files_skips_the_zip(): void
    {
        $this->artisan('app:backup')
            ->expectsOutputToContain('Belum ada file desain')
            ->assertSuccessful();

        $this->assertCount(1, File::glob($this->backupDir.'/*.sqlite'));
        $this->assertCount(0, File::glob($this->backupDir.'/*.zip'));
    }

    public function test_only_the_seven_latest_backups_are_kept(): void
    {
        File::ensureDirectoryExists($this->backupDir);
        foreach (range(1, 8) as $day) {
            $id = sprintf('2026-01-%02d_220000', $day);
            File::put("{$this->backupDir}/{$id}.sqlite", 'lama');
            File::put("{$this->backupDir}/{$id}-file-desain.zip", 'lama');
        }
        File::put($this->backupDir.'/catatan-pribadi.txt', 'bukan backup');

        $this->artisan('app:backup')->assertSuccessful();

        $remaining = collect(File::files($this->backupDir))->map->getFilename();
        $this->assertCount(7, $remaining->filter(fn ($name) => str_ends_with($name, '.sqlite')));
        $this->assertNotContains('2026-01-01_220000.sqlite', $remaining);
        $this->assertNotContains('2026-01-02_220000.sqlite', $remaining);
        $this->assertNotContains('2026-01-02_220000-file-desain.zip', $remaining);
        $this->assertContains('2026-01-03_220000.sqlite', $remaining);
        $this->assertContains('catatan-pribadi.txt', $remaining);
    }

    public function test_restore_brings_back_database_rows_and_design_files(): void
    {
        Category::factory()->count(3)->create();
        Storage::disk('local')->put('design-files/orders/CJP-0002/spanduk.png', 'gambar');
        $this->artisan('app:backup')->assertSuccessful();
        $backup = basename(File::glob($this->backupDir.'/*.sqlite')[0]);

        Category::query()->delete();
        Category::factory()->create();
        Storage::disk('local')->deleteDirectory('design-files/orders');

        $this->artisan('app:restore', ['file' => $backup, '--force' => true])
            ->expectsOutputToContain('Restore selesai')
            ->assertSuccessful();

        $this->assertSame(3, Category::query()->count());
        $this->assertSame('gambar', Storage::disk('local')->get('design-files/orders/CJP-0002/spanduk.png'));
    }

    public function test_restore_database_only_leaves_design_files_alone(): void
    {
        Storage::disk('local')->put('design-files/orders/CJP-0003/lama.pdf', 'lama');
        $this->artisan('app:backup')->assertSuccessful();
        $backup = basename(File::glob($this->backupDir.'/*.sqlite')[0]);
        Storage::disk('local')->deleteDirectory('design-files/orders');

        $this->artisan('app:restore', ['file' => $backup, '--database-only' => true, '--force' => true])
            ->assertSuccessful();

        Storage::disk('local')->assertMissing('design-files/orders/CJP-0003/lama.pdf');
    }

    public function test_restore_asks_for_confirmation_and_can_be_cancelled(): void
    {
        Category::factory()->count(2)->create();
        $this->artisan('app:backup')->assertSuccessful();
        $backup = basename(File::glob($this->backupDir.'/*.sqlite')[0]);
        Category::query()->delete();

        $this->artisan('app:restore', ['file' => $backup])
            ->expectsConfirmation("Isi database sekarang akan diganti dengan backup [{$backup}]. Lanjutkan?", 'no')
            ->expectsOutputToContain('Restore dibatalkan')
            ->assertFailed();

        $this->assertSame(0, Category::query()->count());
    }

    public function test_restore_explains_a_missing_file_and_lists_available_backups(): void
    {
        $this->artisan('app:backup')->assertSuccessful();

        $this->artisan('app:restore', ['file' => 'tidak-ada.sqlite', '--force' => true])
            ->expectsOutputToContain('tidak ditemukan')
            ->expectsOutputToContain('Backup yang tersedia')
            ->assertFailed();
    }

    public function test_restore_refuses_a_mysql_dump_on_a_sqlite_connection(): void
    {
        File::ensureDirectoryExists($this->backupDir);
        File::put($this->backupDir.'/2026-01-01_220000.sql', 'CREATE TABLE x (id int);');
        Category::factory()->create();

        $this->artisan('app:restore', ['file' => '2026-01-01_220000.sql', '--force' => true])
            ->expectsOutputToContain('hanya bisa dipulihkan ke MySQL')
            ->assertFailed();

        $this->assertSame(1, Category::query()->count());
    }

    public function test_restore_rejects_zip_entries_outside_the_design_folder(): void
    {
        File::ensureDirectoryExists($this->backupDir);
        $path = $this->backupDir.'/2026-01-01_220000-file-desain.zip';
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE);
        $zip->addFromString('design-files/orders/../../.env', 'APP_KEY=bocor');
        $zip->close();

        $this->artisan('app:restore', ['file' => basename($path), '--force' => true])
            ->expectsOutputToContain('Isi zip tidak dikenali')
            ->assertFailed();

        Storage::disk('local')->assertMissing('.env');
    }

    public function test_mysql_backup_uses_mysqldump_without_password_on_the_command_line(): void
    {
        config([
            'database.default' => 'mysql',
            'database.connections.mysql.database' => 'printshop',
            'database.connections.mysql.username' => 'root',
            'database.connections.mysql.password' => 'sandi-uji-123',
        ]);

        Process::fake(function (PendingProcess $process) {
            foreach ((array) $process->command as $argument) {
                if (str_starts_with($argument, '--result-file=')) {
                    File::put(substr($argument, strlen('--result-file=')), '-- MySQL dump');
                }
            }

            return Process::result();
        });

        $this->artisan('app:backup')->assertSuccessful();

        Process::assertRan(function (PendingProcess $process) {
            $command = implode(' ', (array) $process->command);

            return str_starts_with($command, 'mysqldump ')
                && str_contains($command, '--defaults-extra-file=')
                && str_contains($command, '--single-transaction')
                && str_ends_with($command, ' printshop')
                && ! str_contains($command, 'sandi-uji-123');
        });
        $this->assertCount(1, File::glob($this->backupDir.'/*.sql'));
    }

    public function test_failed_mysqldump_reports_the_error_and_leaves_no_file(): void
    {
        config(['database.default' => 'mysql']);
        Process::fake(fn () => Process::result(errorOutput: 'Access denied for user', exitCode: 2));

        $this->artisan('app:backup')
            ->expectsOutputToContain('Access denied for user')
            ->assertFailed();

        $this->assertSame([], File::glob($this->backupDir.'/*.sql'));
    }
}
