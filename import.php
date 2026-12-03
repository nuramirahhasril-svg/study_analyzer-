<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/includes/database.php';

// 1. Drop all existing tables to start fresh
$conn->query("SET FOREIGN_KEY_CHECKS = 0");
$result = $conn->query("SHOW TABLES");
while ($row = $result->fetch_array()) {
    $table = $row[0];
    $conn->query("DROP TABLE IF EXISTS `$table`");
}
$conn->query("SET FOREIGN_KEY_CHECKS = 1");

// 2. Import the fresh structure
$sql = file_get_contents(__DIR__ . '/database/database.sql');

if ($conn->multi_query($sql)) {
    do {
        if ($res = $conn->store_result()) {
            $res->free();
        }
    } while ($conn->more_results() && $conn->next_result());
    echo "<h1>Database reset and imported successfully!</h1>";
} else {
    echo "<h1>Error:</h1><p>" . $conn->error . "</p>";
}
?>