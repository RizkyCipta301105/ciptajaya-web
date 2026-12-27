<?php

namespace App\Services;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use ZipArchive;

/**
 * Backup dan restore database plus file desain pesanan.
 *
 * Satu backup = file database (<cap-waktu>.sql untuk MySQL, <cap-waktu>.sqlite untuk SQLite)
 * dan <cap-waktu>-file-desain.zip. Cap waktu yang sama mengikat keduanya.
 */
class BackupService
{
    public const FILES_SUFFIX = '-file-desain.zip';

    private const NAME_PATTERN = '/^(\d{4}-\d{2}-\d{2}_\d{6}(?:-\d+)?)(\.sql|\.sqlite|-file-desain\.zip)$/';

    /**
     * @return array{database: string, files: ?string, deleted: list<string>}
     */
    public function create(): array
    {
        $directory = $this->directory();
        File::ensureDirectoryExists($directory);

        $id = $this->newId($directory);
        $config = DB::connection()->getConfig();

        $database = match ($config['driver']) {
            'mysql', 'mariadb' => $this->dumpMysql($config, "{$directory}/{$id}.sql"),
            'sqlite' => $this->copySqlite($config, "{$directory}/{$id}.sqlite"),
            default => throw new RuntimeException("Driver database [{$config['driver']}] belum didukung. Pakai MySQL atau SQLite."),
        };

        try {
            $files = $this->zipDesignFiles("{$directory}/{$id}".self::FILES_SUFFIX);
        } catch (RuntimeException $exception) {
            File::delete($database);

            throw $exception;
        }

        return [
            'database' => $database,
            'files' => $files,
            'deleted' => $this->prune(),
        ];
    }

    /**
     * Memulihkan dari file .sql, .sqlite, atau -file-desain.zip.
     * File desain dengan cap waktu yang sama ikut dipulihkan kecuali $withFiles false.
     *
     * @return array{database: ?string, files: ?string}
     */
    public function restore(string $file, bool $withFiles = true): array
    {
        $path = $this->resolve($file);
        $name = basename($path);

        if (str_ends_with($name, self::FILES_SUFFIX)) {
            $this->extractDesignFiles($path);

            return ['database' => null, 'files' => $path];
        }

        $driver = DB::connection()->getConfig()['driver'];

        match (true) {
            str_ends_with($name, '.sql') => $this->restoreMysql($path, $driver),
            str_ends_with($name, '.sqlite') => $this->restoreSqlite($path, $driver),
            default => throw new RuntimeException('Jenis file tidak dikenali. Pakai file .sql, .sqlite, atau '.self::FILES_SUFFIX.' hasil app:backup.'),
        };

        $zip = null;
        if ($withFiles && preg_match(self::NAME_PATTERN, $name, $match)) {
            $candidate = dirname($path).'/'.$match[1].self::FILES_SUFFIX;
            if (is_file($candidate)) {
                $this->extractDesignFiles($candidate);
                $zip = $candidate;
            }
        }

        return ['database' => $path, 'files' => $zip];
    }

    /**
     * Nama file backup yang ada, terbaru dulu.
     *
     * @return list<string>
     */
    public function available(): array
    {
        return $this->groups()->flatten()->values()->all();
    }

    /**
     * Hapus backup lama, sisakan config('backup.keep') backup terbaru.
     *
     * @return list<string> nama file yang dihapus
     */
    public function prune(): array
    {
        $keep = max(1, (int) config('backup.keep'));
        $deleted = [];

        foreach ($this->groups()->slice($keep) as $names) {
            foreach ($names as $name) {
                File::delete($this->directory().'/'.$name);
                $deleted[] = $name;
            }
        }

        return $deleted;
    }

    public function directory(): string
    {
        return rtrim((string) config('backup.path'), '/');
    }

    /**
     * File backup dikelompokkan per cap waktu, terbaru dulu.
     *
     * @return Collection<string, list<string>>
     */
    private function groups(): Collection
    {
        if (! is_dir($this->directory())) {
            return collect();
        }

        return collect(File::files($this->directory()))
            ->map(fn ($file) => $file->getFilename())
            ->filter(fn (string $name) => preg_match(self::NAME_PATTERN, $name) === 1)
            ->groupBy(fn (string $name) => preg_replace(self::NAME_PATTERN, '$1', $name))
            ->map(fn (Collection $names) => $names->sort()->values()->all())
            ->sortKeysDesc();
    }

    private function newId(string $directory): string
    {
        $base = now(config('backup.timezone'))->format('Y-m-d_His');
        $id = $base;

        for ($n = 2; glob("{$directory}/{$id}[.-]*") !== []; $n++) {
            $id = "{$base}-{$n}";
        }

        return $id;
    }

    private function resolve(string $file): string
    {
        foreach ([$file, $this->directory().'/'.basename($file)] as $candidate) {
            if (is_file($candidate)) {
                return realpath($candidate);
            }
        }

        throw new RuntimeException("File backup [{$file}] tidak ditemukan di folder ".$this->directory().'.');
    }

    private function dumpMysql(array $config, string $target): string
    {
        $binary = config('backup.mysqldump_binary');

        // Tanpa ini, dump dari server MySQL yang memakai GTID gagal diimpor ulang.
        // mysqldump versi MariaDB tidak mengenal opsi ini.
        try {
            $version = Process::run([$binary, '--version']);
            $gtid = $version->successful() && ! str_contains($version->output(), 'MariaDB')
                ? ['--set-gtid-purged=OFF']
                : [];
        } catch (\Throwable) {
            $gtid = [];
        }

        $result = $this->withOptionFile($config, fn (string $optionFile) => Process::timeout(900)->run([
            $binary,
            '--defaults-extra-file='.$optionFile,
            '--single-transaction',
            '--quick',
            '--no-tablespaces',
            ...$gtid,
            '--default-character-set='.($config['charset'] ?? 'utf8mb4'),
            '--result-file='.$target,
            $config['database'],
        ]));

        if ($result->failed() || ! is_file($target) || filesize($target) === 0) {
            File::delete($target);

            throw new RuntimeException('mysqldump gagal. '.trim($result->errorOutput() ?: $result->output()));
        }

        return $target;
    }

    private function restoreMysql(string $path, string $driver): void
    {
        if (! in_array($driver, ['mysql', 'mariadb'], true)) {
            throw new RuntimeException("File .sql hanya bisa dipulihkan ke MySQL, sedangkan koneksi sekarang [{$driver}].");
        }

        if (filesize($path) === 0) {
            throw new RuntimeException('File backup kosong, database tidak diubah.');
        }

        $connection = DB::connection();
        $config = $connection->getConfig();

        // Pastikan klien mysql ada sebelum tabel dihapus.
        try {
            $clientFound = Process::run([config('backup.mysql_binary'), '--version'])->successful();
        } catch (\Throwable) {
            $clientFound = false;
        }

        if (! $clientFound) {
            throw new RuntimeException('Program mysql tidak ditemukan, database tidak diubah. Isi BACKUP_MYSQL_BINARY dengan path lengkapnya.');
        }

        $connection->getSchemaBuilder()->dropAllTables();
        $connection->getSchemaBuilder()->dropAllViews();
        $connection->disconnect();

        $input = fopen($path, 'r');

        try {
            $result = $this->withOptionFile($config, fn (string $optionFile) => Process::timeout(900)
                ->input($input)
                ->run([
                    config('backup.mysql_binary'),
                    '--defaults-extra-file='.$optionFile,
                    '--default-character-set='.($config['charset'] ?? 'utf8mb4'),
                    $config['database'],
                ]));
        } finally {
            fclose($input);
        }

        if ($result->failed()) {
            throw new RuntimeException('Impor ke MySQL gagal. Database mungkin setengah terisi, jalankan restore lagi setelah masalahnya beres. '.trim($result->errorOutput()));
        }
    }

    private function copySqlite(array $config, string $target): string
    {
        $database = (string) $config['database'];

        if ($database === ':memory:' || ! is_file($database)) {
            throw new RuntimeException('Database SQLite harus berupa file. Database di memori tidak bisa dibackup.');
        }

        if (! copy($database, $target)) {
            throw new RuntimeException("Gagal menyalin database SQLite ke [{$target}].");
        }

        return $target;
    }

    private function restoreSqlite(string $path, string $driver): void
    {
        if ($driver !== 'sqlite') {
            throw new RuntimeException("File .sqlite hanya bisa dipulihkan ke SQLite, sedangkan koneksi sekarang [{$driver}].");
        }

        $database = (string) DB::connection()->getConfig()['database'];
        if ($database === ':memory:') {
            throw new RuntimeException('Database SQLite di memori tidak bisa dipulihkan dari file.');
        }

        if (file_get_contents($path, false, null, 0, 15) !== 'SQLite format 3') {
            throw new RuntimeException('File ini bukan database SQLite, database tidak diubah.');
        }

        DB::disconnect();

        if (! copy($path, $database)) {
            throw new RuntimeException("Gagal menyalin backup ke [{$database}].");
        }
    }

    /**
     * Zip folder file desain pesanan. Mengembalikan null kalau belum ada file.
     */
    private function zipDesignFiles(string $target): ?string
    {
        $disk = $this->filesDisk();
        $files = $disk->allFiles(config('backup.files.directory'));

        if ($files === []) {
            return null;
        }

        $zip = new ZipArchive;
        if ($zip->open($target, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException("Gagal membuat zip [{$target}].");
        }

        foreach ($files as $file) {
            $zip->addFile($disk->path($file), $file);
        }

        if (! $zip->close()) {
            throw new RuntimeException("Gagal menulis zip [{$target}].");
        }

        return $target;
    }

    /**
     * Ekstrak zip ke disk file desain. File yang sudah ada dengan nama sama ditimpa,
     * file lain dibiarkan.
     */
    private function extractDesignFiles(string $path): void
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new RuntimeException("Zip [{$path}] tidak bisa dibuka.");
        }

        $prefix = trim(config('backup.files.directory'), '/').'/';

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entry = (string) $zip->getNameIndex($i);

            if (! str_starts_with($entry, $prefix) || str_contains($entry, '..') || str_contains($entry, '\\')) {
                $zip->close();

                throw new RuntimeException("Isi zip tidak dikenali [{$entry}]. Hanya file di {$prefix} yang boleh dipulihkan.");
            }
        }

        $root = $this->filesDisk()->path('');
        File::ensureDirectoryExists($root);
        $extracted = $zip->extractTo($root);
        $zip->close();

        if (! $extracted) {
            throw new RuntimeException("Gagal mengekstrak [{$path}].");
        }
    }

    private function filesDisk(): Filesystem
    {
        return Storage::disk(config('backup.files.disk'));
    }

    /**
     * Kredensial MySQL ditulis ke file sementara (izin 0600) supaya password
     * tidak muncul di daftar proses server.
     */
    private function withOptionFile(array $config, callable $callback)
    {
        $host = $config['host'] ?? '127.0.0.1';
        $lines = ['[client]', 'user='.$this->optionValue((string) $config['username'])];

        if ((string) ($config['password'] ?? '') !== '') {
            $lines[] = 'password='.$this->optionValue((string) $config['password']);
        }

        $lines[] = 'host='.$this->optionValue((string) (is_array($host) ? $host[0] : $host));
        $lines[] = 'port='.(int) ($config['port'] ?? 3306);

        if ((string) ($config['unix_socket'] ?? '') !== '') {
            $lines[] = 'socket='.$this->optionValue((string) $config['unix_socket']);
        }

        $optionFile = tempnam(sys_get_temp_dir(), 'cjp-mysql-');
        chmod($optionFile, 0600);
        file_put_contents($optionFile, implode("\n", $lines)."\n");

        try {
            return $callback($optionFile);
        } finally {
            File::delete($optionFile);
        }
    }

    private function optionValue(string $value): string
    {
        return '"'.addcslashes($value, '\\"').'"';
    }
}
