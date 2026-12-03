<?php
/**
 * Read-only upcoming planner entries for the opt-in planner analyzer.
 *
 * Request: GET (authenticated website session)
 */
require_once __DIR__ . '/../includes/init.php';

header('Cache-Control: no-store');

if (!isLoggedIn()) {
    jsonResponse(401, ['error' => 'Please log in to analyze your study planner.']);
}
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(405, ['error' => 'This action requires a GET request.']);
}

$userId = currentUserId();

try {
    $query = $conn->prepare(
        "SELECT title, notes, plan_date, plan_time
         FROM study_plans
         WHERE user_id = ?
           AND plan_date >= CURDATE()
           AND plan_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
           AND (
               plan_date > CURDATE()
               OR plan_time IS NULL
               OR plan_time >= CURTIME()
           )
         ORDER BY plan_date, plan_time IS NULL, plan_time, id
         LIMIT 51"
    );
    $query->bind_param('i', $userId);
    $query->execute();
    $query->bind_result($title, $notes, $date, $time);

    $plans = [];
    while ($query->fetch()) {
        $plans[] = [
            'title' => (string) $title,
            'notes' => (string) $notes,
            'date' => (string) $date,
            'time' => $time,
        ];
    }
    $query->close();

    $hasMore = count($plans) > 50;
    if ($hasMore) {
        $plans = array_slice($plans, 0, 50);
    }

    jsonResponse(200, [
        'window_days' => 30,
        'plans' => $plans,
        'has_more' => $hasMore,
    ]);
} catch (mysqli_sql_exception $e) {
    error_log('Planner insights could not be loaded: ' . $e->getMessage());
    jsonResponse(500, ['error' => 'Your planner could not be analyzed. Please try again.']);
}
