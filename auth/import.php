<?php
ini_set('display_errors', 1);
require_once __DIR__ . '/includes/database.php';

// Read the database.sql file
$sql = file_get_contents(__DIR__ . '/database/database.sql');

// Execute the SQL
if ($conn->multi_query($sql)) {
    do {
        if ($res = $conn->store_result()) { $res->free(); }
    } while ($conn->more_results() && $conn->next_result());
    echo "<h1>Database imported successfully!</h1>";
} else {
    echo "<h1>Error importing database:</h1>";
    echo "<p>" . $conn->error . "</p>";
}
?>