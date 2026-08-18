<?php

require_once __DIR__ . '/../vendor/autoload.php';

use App\Config;
use App\Database;

Config::load(__DIR__ . '/..');

$debug = filter_var(Config::get('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOLEAN);
error_reporting($debug ? E_ALL : 0);
ini_set('display_errors', $debug ? '1' : '0');

try {
    $conn = Database::connection();
} catch (\mysqli_sql_exception $e) {
    error_log('Database connection failed: ' . $e->getMessage());
    die('Connection failed. Please try again later.');
}
