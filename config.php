<?php
/**
 * Floral Delights – configuration
 *
 * DEFAULT: SQLite (zero setup – the database file is created automatically).
 * To use MySQL/MariaDB (XAMPP, WAMP...):
 *   1. create an empty database:  CREATE DATABASE floral_delights CHARACTER SET utf8mb4;
 *   2. change 'driver' to 'mysql' and fill in host/name/user/pass below.
 *   The tables and sample data are created automatically on first page load.
 */
return [
    'db' => [
        'driver'      => 'sqlite',                       // 'sqlite' or 'mysql'
        'sqlite_path' => __DIR__ . '/storage/floral.sqlite',
        'host'        => '127.0.0.1',
        'name'        => 'floral_delights',
        'user'        => 'root',
        'pass'        => '',
        'charset'     => 'utf8mb4',
    ],

    // Admin account created on first run. CHANGE THE PASSWORD after logging in
    // (or edit it here BEFORE the first run).
    'admin' => [
        'name'     => 'Store Admin',
        'email'    => 'admin@floraldelights.com',
        'password' => 'Admin@123',
    ],

    'delivery_fees' => ['standard' => 0, 'express' => 99, 'sameday' => 199],
    'cod_fee'       => 20,
];
