<?php

$dbHost = 'localhost';
$dbPort = 3306;
$dbUser = 'root';
$dbPassword = '';
$dbName = 'study_analyzer';

if (is_file(__DIR__ . '/db_hosting.php')) {
    require __DIR__ . '/db_hosting.php';
}


$databaseUrl = getenv('MYSQL_URL') ?: getenv('DATABASE_URL');
if ($databaseUrl) {
    $url = parse_url($databaseUrl);
    $dbHost = $url['host'] ?? $dbHost;
    $dbPort = (int) ($url['port'] ?? $dbPort);
    $dbUser = urldecode($url['user'] ?? $dbUser);
    $dbPassword = urldecode($url['pass'] ?? '');
    $dbName = ltrim($url['path'] ?? '', '/') ?: $dbName;
} else {
    // Fallback for Railway's separate variables
    $dbHost = getenv('MYSQLHOST') ?: $dbHost;
    $dbPort = (int) (getenv('MYSQLPORT') ?: $dbPort);
    $dbUser = getenv('MYSQLUSER') ?: $dbUser;
    $dbPassword = getenv('MYSQLPASSWORD') ?: $dbPassword;
    $dbName = getenv('MYSQLDATABASE') ?: $dbName;
}


$dbTimeZone = getenv('DB_TIMEZONE') ?: ($dbTimeZone ?? '+08:00');


mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli($dbHost, $dbUser, $dbPassword, $dbName, $dbPort);
    $conn->set_charset('utf8mb4');
    $setZone = $conn->prepare('SET time_zone = ?');
    $setZone->bind_param('s', $dbTimeZone);
    $setZone->execute();
    $setZone->close();
} catch (mysqli_sql_exception $e) {
    error_log('Database Error: ' . $e->getMessage());

    if (PHP_SAPI === 'cli') {
        exit(1); // dijalankan dari terminal (database/install.php): beri tanda gagal
    }
    die('Database connection failed. Please check your connection and database tables.');
}
