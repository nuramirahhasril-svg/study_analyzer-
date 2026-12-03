<?php
ini_set('display_errors', 1);
require_once __DIR__ . '/includes/database.php';

// 1. Drop the old broken tables
$conn->query("SET FOREIGN_KEY_CHECKS = 0");
$conn->query("DROP TABLE IF EXISTS study_preferences");
$conn->query("DROP TABLE IF EXISTS study_sessions");
$conn->query("SET FOREIGN_KEY_CHECKS = 1");

// 2. Create tables with the EXACT column names your PHP expects
$sql = "
CREATE TABLE study_preferences (
    user_id INT PRIMARY KEY,
    daily_goal_minutes INT DEFAULT 120,
    default_session_minutes INT DEFAULT 25,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE study_sessions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    subject VARCHAR(100) NOT NULL,
    planned_minutes INT NOT NULL,
    actual_seconds INT DEFAULT 0,
    status ENUM('running', 'paused', 'completed') DEFAULT 'running',
    started_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    ended_at DATETIME NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
";

if ($conn->multi_query($sql)) {
    do {
        if ($res = $conn->store_result()) { $res->free(); }
    } while ($conn->more_results() && $conn->next_result());
    echo "<h1>Tables fixed successfully! Go back to the app.</h1>";
} else {
    echo "<h1>Error:</h1><p>" . $conn->error . "</p>";
}
?>