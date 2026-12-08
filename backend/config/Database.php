<?php
declare(strict_types=1);
final class Database {
    public static function connect(): PDO {
        $root = dirname(__DIR__, 2);
        if (!is_file($root.'/.env')) throw new RuntimeException('Copy .env.example to .env first.');
        $env = parse_ini_file($root.'/.env', false, INI_SCANNER_RAW);
        if ($env === false) throw new RuntimeException('Invalid .env file.');
        date_default_timezone_set($env['APP_TIMEZONE'] ?? 'Asia/Manila');
        return new PDO('mysql:host='.$env['DB_HOST'].';port='.$env['DB_PORT'].';dbname='.$env['DB_NAME'].';charset=utf8mb4', $env['DB_USER'], $env['DB_PASSWORD'], [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);
    }
}
