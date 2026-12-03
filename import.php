<?php
ini_set('display_errors', 1);
require_once __DIR__ . '/includes/database.php';

// 1. Drop all existing tables to clear out the broken ones
$conn->query("SET FOREIGN_KEY_CHECKS = 0");
$result = $conn->query("SHOW TABLES");
while ($row = $result->fetch_array()) {
    $conn->query("DROP TABLE IF EXISTS `{$row[0]}`");
}
$conn->query("SET FOREIGN_KEY_CHECKS = 1");

// 2. Import the exact structure and data from your local export
$sql = file_get_contents(__DIR__ . '/local_data.sql');

if ($conn->multi_query($sql)) {
    do {
        if ($res = $conn->store_result()) { $res->free(); }
    } while ($conn->more_results() && $conn->next_result());
    echo "<h1>Database imported perfectly! Go to home.php</h1>";
} else {
    echo "<h1>Error:</h1><p>" . $conn->error . "</p>";
}
?>