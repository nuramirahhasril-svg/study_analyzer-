<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/includes/database.php';

$sql = file_get_contents(__DIR__ . '/local_data.sql');

// Temporarily ignore strict errors so it skips existing tables
mysqli_report(MYSQLI_REPORT_OFF);

if ($conn->multi_query($sql)) {
    do {
        if ($result = $conn->store_result()) {
            $result->free();
        }
    } while ($conn->more_results() && $conn->next_result());
    
    echo "<h1>Import finished! You can now log in.</h1>";
} else {
    echo "<h1>Error:</h1><p>" . $conn->error . "</p>";
}
?>