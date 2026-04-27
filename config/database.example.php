<?php
// Rename file ini menjadi database.php lalu isi sesuai konfigurasi server
return [
    'host'     => '127.0.0.1',
    'port'     => 3306,
    'dbname'   => 'nama_database',
    'username' => 'root',
    'password' => '',
    'charset'  => 'utf8mb4',
    'options'  => [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ],
];
