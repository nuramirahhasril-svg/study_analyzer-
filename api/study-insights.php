<?php
/**
 * Read-only, aggregated study summary for the AI study coach.
 *
 * Request: GET (authenticated website session)
 */
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/study_stats.php';

header('Cache-Control: no-store');

if (!isLoggedIn()) {
    jsonResponse(401, ['error' => 'Please log in to analyze your study patterns.']);
}
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(405, ['error' => 'This action requires a GET request.']);
}

$userId = currentUserId();

try {
    $preferencesQuery = $conn->prepare(
        'SELECT daily_goal_minutes, default_session_minutes
         FROM study_preferences WHERE user_id = ?'
    );
    $preferencesQuery->bind_param('i', $userId);
    $preferencesQuery->execute();
    $preferencesQuery->bind_result($dailyGoal, $defaultSession);
    $hasPreferences = $preferencesQuery->fetch();
    $preferencesQuery->close();
    $weeklyAverage = getWeeklyAverageMinutes($conn, $userId);

    $summaryQuery = $conn->prepare(
        "SELECT COUNT(*), COUNT(DISTINCT DATE(started_at)), AVG(elapsed_seconds)
         FROM study_sessions
         WHERE user_id = ? AND status = 'completed'
           AND started_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)"
    );
    $summaryQuery->bind_param('i', $userId);
    $summaryQuery->execute();
    $summaryQuery->bind_result($sessionCount, $studyDays, $averageSeconds);
    $summaryQuery->fetch();
    $summaryQuery->close();

    $periodQuery = $conn->prepare(
        "SELECT
            CASE
                WHEN HOUR(started_at) < 5 THEN 'Overnight (12-5 AM)'
                WHEN HOUR(started_at) < 11 THEN 'Morning (5-11 AM)'
                WHEN HOUR(started_at) < 17 THEN 'Afternoon (11 AM-5 PM)'
                WHEN HOUR(started_at) < 22 THEN 'Evening (5-10 PM)'
                ELSE 'Late night (10 PM-12 AM)'
            END AS study_period,
            COUNT(*), COUNT(DISTINCT DATE(started_at)),
            ROUND(AVG(elapsed_seconds) / 60, 1),
            ROUND(SUM(elapsed_seconds) / 60)
         FROM study_sessions
         WHERE user_id = ? AND status = 'completed'
           AND started_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
         GROUP BY study_period
         ORDER BY MIN(HOUR(started_at))"
    );
    $periodQuery->bind_param('i', $userId);
    $periodQuery->execute();
    $periodQuery->bind_result($period, $periodSessions, $periodDays, $periodAverage, $periodTotal);

    $timePeriods = [];
    while ($periodQuery->fetch()) {
        $timePeriods[] = [
            'period' => $period,
            'sessions' => (int) $periodSessions,
            'study_days' => (int) $periodDays,
            'average_session_minutes' => (float) $periodAverage,
            'total_minutes' => (int) $periodTotal,
        ];
    }
    $periodQuery->close();

    $subjectQuery = $conn->prepare(
        "SELECT subject, COUNT(*), ROUND(AVG(elapsed_seconds) / 60, 1),
                ROUND(SUM(elapsed_seconds) / 60)
         FROM study_sessions
         WHERE user_id = ? AND status = 'completed'
           AND started_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
         GROUP BY subject
         ORDER BY COUNT(*) DESC, SUM(elapsed_seconds) DESC
         LIMIT 5"
    );
    $subjectQuery->bind_param('i', $userId);
    $subjectQuery->execute();
    $subjectQuery->bind_result($subject, $subjectSessions, $subjectAverage, $subjectTotal);

    $subjects = [];
    while ($subjectQuery->fetch()) {
        $subjects[] = [
            'subject' => $subject,
            'sessions' => (int) $subjectSessions,
            'average_session_minutes' => (float) $subjectAverage,
            'total_minutes' => (int) $subjectTotal,
        ];
    }
    $subjectQuery->close();

    jsonResponse(200, [
        'period_days' => 30,
        'time_zone' => $dbTimeZone,
        'completed_sessions' => (int) $sessionCount,
        'study_days' => (int) $studyDays,
        'average_session_minutes' => $averageSeconds === null
            ? 0
            : round((float) $averageSeconds / 60, 1),
        'daily_goal_minutes' => $hasPreferences ? (int) $dailyGoal : 120,
        'default_session_minutes' => $hasPreferences ? (int) $defaultSession : 25,
        'seven_day_daily_average_minutes' => $weeklyAverage,
        'time_periods' => $timePeriods,
        'subjects' => $subjects,
    ]);
} catch (mysqli_sql_exception $e) {
    error_log('Study insights could not be loaded: ' . $e->getMessage());
    jsonResponse(500, ['error' => 'Your study data could not be analyzed. Please try again.']);
}
