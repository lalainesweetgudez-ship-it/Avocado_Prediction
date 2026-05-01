<?php

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$configuredHost = getenv('DB_HOST') ?: 'localhost';
$configuredPort = getenv('DB_PORT') ?: '3306';
$configuredName = getenv('DB_NAME') ?: 'avopred_db';
$configuredUser = getenv('DB_USER');
$configuredPass = getenv('DB_PASS');

$connectionOptions = [];

if ($configuredUser !== false) {
    $connectionOptions[] = [
        'host' => $configuredHost,
        'user' => $configuredUser,
        'password' => $configuredPass !== false ? $configuredPass : '',
        'database' => $configuredName,
        'port' => (int) $configuredPort,
    ];
}

$connectionOptions[] = [
    'host' => 'localhost',
    'user' => 'lalainegudez',
    'password' => 'avopredsystem',
    'database' => 'avopred_db',
    'port' => 3306,
];

$connectionOptions[] = [
    'host' => '127.0.0.1',
    'user' => 'lalainegudez',
    'password' => 'avopredsystem',
    'database' => 'avopred_db',
    'port' => 3306,
];

$connectionOptions[] = [
    'host' => 'localhost',
    'user' => 'root',
    'password' => '',
    'database' => 'avopred_db',
    'port' => 3306,
];

$connectionOptions[] = [
    'host' => '127.0.0.1',
    'user' => 'root',
    'password' => '',
    'database' => 'avopred_db',
    'port' => 3306,
];

$conn = null;
$lastError = 'Unknown database error.';

foreach ($connectionOptions as $option) {
    try {
        $conn = new mysqli(
            $option['host'],
            $option['user'],
            $option['password'],
            $option['database'],
            $option['port']
        );
        $conn->set_charset('utf8mb4');
        break;
    } catch (mysqli_sql_exception $exception) {
        $lastError = $exception->getMessage();
        $conn = null;
    }
}

if ($conn === null) {
    http_response_code(500);
    die('Database connection failed: ' . htmlspecialchars($lastError, ENT_QUOTES, 'UTF-8'));
}
