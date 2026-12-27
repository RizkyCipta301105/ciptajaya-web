<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Backup database dan file desain pesanan
    |--------------------------------------------------------------------------
    |
    | Dipakai oleh `php artisan app:backup` dan `php artisan app:restore`.
    | Satu backup terdiri dari dump database (.sql untuk MySQL, .sqlite untuk
    | SQLite) dan zip folder file desain pesanan dengan cap waktu yang sama.
    |
    */

    'path' => env('BACKUP_PATH') ?: storage_path('app/backups'),

    // Jumlah backup terbaru yang disimpan. Backup yang lebih lama dihapus otomatis.
    'keep' => (int) (env('BACKUP_KEEP') ?: 7),

    // Cap waktu nama file memakai WIB, sama dengan jam toko.
    'timezone' => 'Asia/Jakarta',

    'files' => [
        'disk' => 'local',
        'directory' => 'design-files/orders',
    ],

    // Isi path lengkap kalau mysqldump atau mysql tidak ada di PATH server.
    'mysqldump_binary' => env('BACKUP_MYSQLDUMP_BINARY') ?: 'mysqldump',
    'mysql_binary' => env('BACKUP_MYSQL_BINARY') ?: 'mysql',

];
