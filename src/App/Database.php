<?php

namespace App;

use mysqli;

final class Database
{
    private static ?mysqli $connection = null;

    public static function connection(): mysqli
    {
        if (self::$connection instanceof mysqli) {
            return self::$connection;
        }

        $host = Config::get('DB_HOST', '127.0.0.1');
        $port = (int) Config::get('DB_PORT', '3306');
        $database = Config::get('DB_DATABASE', 'real_estate');
        $username = Config::get('DB_USERNAME', 'root');
        $password = Config::get('DB_PASSWORD', '');

        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

        $connection = new mysqli($host, $username, $password, $database, $port);
        $connection->set_charset('utf8mb4');

        self::$connection = $connection;

        return $connection;
    }
}
