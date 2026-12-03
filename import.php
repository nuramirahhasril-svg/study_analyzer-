<?php
// Turn on error reporting so we can see what's wrong
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Only include the database connection directly, bypassing the login check
require_once __DIR__ . '/includes/database.php';

$sql = file_get_contents(__DIR__ . '/database/database.sql');

if ($conn->multi_query($sql)) {
    do {
        if ($result = $conn->store_result()) {
            $result->free();
        }
    } while ($conn->more_results() && $conn->next_result());
    echo "<h1>Database imported successfully!</h1>";
} else {
    echo "<h1>Error importing database:</h1>";
    echo "<p>" . $conn->error . "</p>";
}
?>