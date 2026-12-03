<?php
/**
 * STATISTIK BELAJAR
 *
 * Kumpulan fungsi untuk ambil data belajar user dari database:
 * target hari, minutes belajar hari ini, streak, 7 hari,
 * recomendation hari ini, sesi yang sedang berjalan.
 *
 * pakai kat home.php, timer.php, dan progress.php.
 */

/**
 * Pengaturan belajar user (target harian & time sesi default).
 
 *
 * @return array{daily_goal: int, default_session: int}
 */
function getStudyPreferences(mysqli $conn, int $userId): array
{
    // INSERT IGNORE = buat baris baru kalau takde.
    $insert = $conn->prepare('INSERT IGNORE INTO study_preferences (user_id) VALUES (?)');
    $insert->bind_param('i', $userId);
    $insert->execute();
    $insert->close();

    $query = $conn->prepare(
        'SELECT daily_goal_minutes, default_session_minutes
         FROM study_preferences WHERE user_id = ?'
    );
    $query->bind_param('i', $userId);
    $query->execute();
    $query->bind_result($dailyGoal, $defaultSession);
    $query->fetch();
    $query->close();

    return [
        'daily_goal' => (int) $dailyGoal,
        'default_session' => (int) $defaultSession,
    ];
}

/** total study yang dah selesai hari ini. */
function getMinutesStudiedToday(mysqli $conn, int $userId): int
{
    $query = $conn->prepare(
        "SELECT COALESCE(SUM(elapsed_seconds), 0)
         FROM study_sessions
         WHERE user_id = ? AND status = 'completed'
           AND DATE(ended_at) = CURDATE()"
    );
    $query->bind_param('i', $userId);
    $query->execute();
    $query->bind_result($seconds);
    $query->fetch();
    $query->close();

    return (int) floor($seconds / 60);
}

/**
 * Streak = berapa hari berturut-turut user belajar.
 * Kalau hari ini belum belajar, streak kita start dari terakhir
 * (jadi streak tak  hilang ).
 */
function getStudyStreak(mysqli $conn, int $userId, DateTimeImmutable $today): int
{
    // Ambil semua tanggal (maks. 1 tahun ) di mana user selesaikan sesi.
    $query = $conn->prepare(
        "SELECT DATE(ended_at) AS study_date
         FROM study_sessions
         WHERE user_id = ? AND status = 'completed'
           AND ended_at >= DATE_SUB(CURDATE(), INTERVAL 366 DAY)
         GROUP BY DATE(ended_at)
         ORDER BY study_date DESC"
    );
    $query->bind_param('i', $userId);
    $query->execute();
    $query->bind_result($studyDate);
    $studyDates = [];
    while ($query->fetch()) {
        $studyDates[] = $studyDate;
    }
    $query->close();

    $day = $today;
    if ($studyDates && $studyDates[0] !== $day->format('Y-m-d')) {
        $day = $day->modify('-1 day');
    }

    $streak = 0;
    while (in_array($day->format('Y-m-d'), $studyDates, true)) {
        $streak++;
        $day = $day->modify('-1 day');
    }
    return $streak;
}
function getWeeklyAverageMinutes(mysqli $conn, int $userId): int
{
    $query = $conn->prepare(
        "SELECT COALESCE(SUM(elapsed_seconds), 0)
         FROM study_sessions
         WHERE user_id = ? AND status = 'completed'
           AND ended_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)"
    );
    $query->bind_param('i', $userId);
    $query->execute();
    $query->bind_result($seconds);
    $query->fetch();
    $query->close();

    return (int) floor($seconds / 7 / 60);
}

/**
 * recommendation  belajar untuk hari ini *
 * @return array{minutes: int, reason: string}
 */
function getTodaySuggestion(mysqli $conn, int $userId, array $preferences, int $todayMinutes, int $weeklyAverage): array
{
    $remainingMinutes = max(0, $preferences['daily_goal'] - $todayMinutes);
    $minutes = min($preferences['default_session'], $remainingMinutes);

    if ($minutes === 0) {
        $reason = 'You have reached your daily study goal. Take a well-earned break.';
    } elseif ($weeklyAverage === 0) {
        $reason = 'Start with a focused ' . $minutes . '-minute session and build a steady routine.';
    } else {
        $reason = 'Your 7-day average is ' . $weeklyAverage . ' minutes a day. Try ' .
            $minutes . ' focused minutes today.';
    }

    $save = $conn->prepare(
        'INSERT INTO study_recommendations
            (user_id, recommendation_date, recommended_minutes, reason)
         VALUES (?, CURDATE(), ?, ?)
         ON DUPLICATE KEY UPDATE
            recommended_minutes = VALUES(recommended_minutes),
            reason = VALUES(reason)'
    );
    $save->bind_param('iis', $userId, $minutes, $reason);
    $save->execute();
    $save->close();

    return ['minutes' => $minutes, 'reason' => $reason];
}

/**
 * kira masa belajar sebuah sesi
 *
 * @param int      $savedSeconds   detik yang sudah tersimpan di kolom elapsed_seconds
 * @param int|null $runningSeconds detik sejak sesi terakhir di-start/resume (null kalau sedang pause)
 */
function countStudiedSeconds(int $savedSeconds, ?int $runningSeconds): int
{
    return $savedSeconds + max(0, (int) $runningSeconds);
}

/**
 * Sesi timer yang sedang berjalan atau di-pause (null kalau tidak ada).
 *
 * @return array{id: int, subject: string, planned_seconds: int, elapsed_seconds: int, status: string}|null
 */
function getActiveSession(mysqli $conn, int $userId): ?array
{
    // PENTING: lama sesi berjalan kira di MySQL (TIMESTAMPDIFF ... NOW()), bukan di PHP.
    // running_since disimpan pakai jam MySQL, sedangkan zon waktu PHP  berbeza
    // Kalau kira pakai jam PHP, timer bleh langsung habis (00:00) saat page di-reload.
    $query = $conn->prepare(
        "SELECT id, subject, planned_seconds, elapsed_seconds, status,
                TIMESTAMPDIFF(SECOND, running_since, NOW()) AS running_seconds
         FROM study_sessions
         WHERE user_id = ? AND status IN ('running', 'paused')
         ORDER BY id DESC LIMIT 1"
    );
    $query->bind_param('i', $userId);
    $query->execute();
    $query->bind_result($id, $subject, $plannedSeconds, $savedSeconds, $status, $runningSeconds);
    $found = $query->fetch();
    $query->close();

    if (!$found) {
        return null;
    }

    $studiedSeconds = countStudiedSeconds(
        (int) $savedSeconds,
        $status === 'running' ? $runningSeconds : null
    );

    return [
        'id' => (int) $id,
        'subject' => $subject,
        'planned_seconds' => (int) $plannedSeconds,
        'elapsed_seconds' => min($studiedSeconds, (int) $plannedSeconds),
        'status' => $status,
    ];
}

/**
 *  belajar terakhir yang dah selesai.
 *
 * @return list<array{subject: string, minutes: int, ended_at: string|null}>
 */
function getRecentSessions(mysqli $conn, int $userId, int $limit = 15): array
{
        $query = $conn->prepare(
        "SELECT subject, elapsed_seconds, DATE(ended_at) as session_date, ended_at
         FROM study_sessions
         WHERE user_id = ? AND status = 'completed'
         ORDER BY ended_at DESC LIMIT ?"
    );
    $query->bind_param('ii', $userId, $limit);        // <-- Make sure this is here
    $query->execute();                                // <-- And this is here
    $query->bind_result($subject, $seconds, $sessionDate, $endedAt); // <-- Only once, at the bottom


        $sessions = [];
    while ($query->fetch()) {
        $sessions[] = [
            'subject' => $subject,
            'minutes' => (int) floor($seconds / 60),
            'ended_at' => $endedAt,
            'date' => $sessionDate, // <-- Make sure this is here!
        ];
    }
    $query->close();

    return $sessions;
}

/**
 * Get total minutes and percentage per subject for the last 30 days.
 */
function getSubjectPatterns(mysqli $conn, int $userId, int $days = 30): array
{
    $query = $conn->prepare(
        "SELECT subject, SUM(elapsed_seconds) as total_seconds
         FROM study_sessions
         WHERE user_id = ? AND status = 'completed' 
           AND ended_at >= DATE_SUB(NOW(), INTERVAL ? DAY)
         GROUP BY subject
         ORDER BY total_seconds DESC"
    );
    $query->bind_param('ii', $userId, $days);
    $query->execute();
    $query->bind_result($subject, $seconds);

    $subjects = [];
    $totalSeconds = 0;
    while ($query->fetch()) {
        $subjects[] = ['subject' => $subject ?: 'Uncategorized', 'seconds' => (int)$seconds];
        $totalSeconds += (int)$seconds;
    }
    $query->close();

    $result = [];
    foreach ($subjects as $row) {
        $percent = $totalSeconds > 0 ? round(($row['seconds'] / $totalSeconds) * 100) : 0;
        $result[] = [
            'subject' => $row['subject'],
            'minutes' => floor($row['seconds'] / 60),
            'percent' => $percent
        ];
    }
    return $result;
}

/**
 * Get total minutes per hour of the day for the last 30 days.
 */
function getHourlyPatterns(mysqli $conn, int $userId, int $days = 30): array
{
    $query = $conn->prepare(
        "SELECT HOUR(ended_at) as hr, SUM(elapsed_seconds) as total_seconds
         FROM study_sessions
         WHERE user_id = ? AND status = 'completed' 
           AND ended_at >= DATE_SUB(NOW(), INTERVAL ? DAY)
         GROUP BY HOUR(ended_at)"
    );
    $query->bind_param('ii', $userId, $days);
    $query->execute();
    $query->bind_result($hour, $seconds);

    $hours = [];
    while ($query->fetch()) {
        $hours[(int)$hour] = floor($seconds / 60);
    }
    $query->close();
    return $hours;
}

/**
 * Get study minutes grouped by the last 6 weeks for the Progress page chart.
 */
function getLast6WeeksHabitBars(mysqli $conn, int $userId, DateTimeImmutable $today): array
{
    // Start 6 weeks ago on a Monday
    $start = $today->modify('monday this week')->modify('-5 weeks');
    
    $query = $conn->prepare(
        "SELECT DATE(ended_at), SUM(elapsed_seconds)
         FROM study_sessions
         WHERE user_id = ? AND status = 'completed'
           AND ended_at >= ?
         GROUP BY DATE(ended_at)"
    );
    $startDate = $start->format('Y-m-d');
    $query->bind_param('is', $userId, $startDate);
    $query->execute();
    $query->bind_result($date, $seconds);

    $minutesByDate = [];
    while ($query->fetch()) {
        if ($date !== null) {
            $minutesByDate[$date] = (int) floor($seconds / 60);
        }
    }
    $query->close();

    // Build the 6 weeks of bars
    $bars = [];
    for ($i = 0; $i < 6; $i++) {
        $weekStart = $start->modify('+' . ($i * 7) . ' days');
        $weekMinutes = 0;
        
        for ($j = 0; $j < 7; $j++) {
            $day = $weekStart->modify('+' . $j . ' days');
            $weekMinutes += $minutesByDate[$day->format('Y-m-d')] ?? 0;
        }

        $bars[] = [
            'label' => 'Week ' . ($i + 1),
            'minutes' => $weekMinutes
        ];
    }

    return $bars;
}

/**
 * Get study minutes grouped by Time of Day and Day of Week (for AI Pattern Analyzer).
 */
function getBehavioralPatterns(mysqli $conn, int $userId, int $days = 30): array
{
    // 1. Day of Week
    $query = $conn->prepare(
        "SELECT DAYNAME(ended_at) as day_name, SUM(elapsed_seconds) as total_seconds
         FROM study_sessions
         WHERE user_id = ? AND status = 'completed' AND ended_at >= DATE_SUB(NOW(), INTERVAL ? DAY)
         GROUP BY DAYNAME(ended_at)"
    );
    $query->bind_param('ii', $userId, $days);
    $query->execute();
    $query->bind_result($dayName, $seconds);
    
    $daysData = [];
    while ($query->fetch()) {
        $daysData[$dayName] = (int) floor($seconds / 60);
    }
    $query->close();

    // 2. Time of Day
    $query = $conn->prepare(
        "SELECT 
            CASE 
                WHEN HOUR(ended_at) >= 5 AND HOUR(ended_at) < 12 THEN 'Morning'
                WHEN HOUR(ended_at) >= 12 AND HOUR(ended_at) < 17 THEN 'Afternoon'
                WHEN HOUR(ended_at) >= 17 AND HOUR(ended_at) < 21 THEN 'Evening'
                ELSE 'Night'
            END as time_of_day,
            SUM(elapsed_seconds) as total_seconds
         FROM study_sessions
         WHERE user_id = ? AND status = 'completed' AND ended_at >= DATE_SUB(NOW(), INTERVAL ? DAY)
         GROUP BY time_of_day"
    );
    $query->bind_param('ii', $userId, $days);
    $query->execute();
    $query->bind_result($timeOfDay, $seconds);
    
    $timeData = [];
    while ($query->fetch()) {
        $timeData[$timeOfDay] = (int) floor($seconds / 60);
    }
    $query->close();

    return [
        'by_day' => $daysData,
        'by_time' => $timeData
    ];
}

/**
 * Get upcoming plans specifically for the AI.
 */
function getUpcomingPlansForAi(mysqli $conn, int $userId, DateTimeImmutable $today): array
{
    $endDate = $today->modify('+30 days')->format('Y-m-d');
    
    $query = $conn->prepare(
        "SELECT title, notes, plan_date, plan_time
         FROM study_plans
         WHERE user_id = ? AND plan_date >= CURDATE() AND plan_date <= ?
         ORDER BY plan_date, plan_time IS NULL, plan_time
         LIMIT 50"
    );
    $query->bind_param('is', $userId, $endDate);
    $query->execute();
    $query->bind_result($title, $notes, $date, $time);

    $plans = [];
    while ($query->fetch()) {
        $plans[] = [
            'title' => $title ?? '',
            'notes' => $notes ?? '',
            'date' => $date,
            'time' => $time
        ];
    }
    $query->close();

    return $plans;
}