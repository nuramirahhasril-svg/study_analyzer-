<?php
require_once __DIR__ . '/includes/init.php';

$sql = file_get_contents(__DIR__ . '/database/database.sql');

if ($conn->multi_query($sql)) {
    do {
        // Consume results to prevent errors
        if ($result = $conn->store_result()) {
            $result->free();
        }
    } while ($conn->more_results() && $conn->next_result());
    echo "<h1>Database imported successfully!</h1>";
} else {
    echo "<h1>Error importing database:</h1>";
    echo "<p>" . $conn->error . "</p>";
}