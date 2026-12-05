<?php
/**
 * HALAMAN HOME (dashboard utama)
 * Ringkasan: target harian, streak, rata-rata 7 hari, AI recommendation, dan sesi terakhir.
 */
require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/study_stats.php';
require_once __DIR__ . '/includes/planner_data.php';
requireLogin();

// ----- 1. Ambil data dari database -----
$userId = currentUserId();
$today = getToday($conn);

$preferences = getStudyPreferences($conn, $userId);
$dailyGoal = $preferences['daily_goal'];
$todayMinutes = getMinutesStudiedToday($conn, $userId);
$remainingMinutes = max(0, $dailyGoal - $todayMinutes);
$dailyGoalProgress = min(100, (int) round($todayMinutes / max(1, $dailyGoal) * 100));

$streakDays = getStudyStreak($conn, $userId, $today);
$weeklyAverage = getWeeklyAverageMinutes($conn, $userId);
$activeSession = getActiveSession($conn, $userId);
$recentSessions = getRecentSessions($conn, $userId);
// Calculate trend: This week vs Last week
$thisWeekMinutes = $weeklyAverage; 

$lastWeekQuery = $conn->prepare(
    "SELECT SUM(elapsed_seconds) FROM study_sessions 
     WHERE user_id = ? AND status = 'completed' 
     AND ended_at >= DATE_SUB(CURDATE(), INTERVAL 14 DAY) 
     AND ended_at < DATE_SUB(CURDATE(), INTERVAL 7 DAY)"
);
$lastWeekQuery->bind_param('i', $userId);
$lastWeekQuery->execute();
$lastWeekQuery->bind_result($lastWeekSeconds);
$lastWeekQuery->fetch();
$lastWeekQuery->close();

$lastWeekAverage = floor(($lastWeekSeconds ?? 0) / 60 / 7);

$trendPercentage = 0;
$trendDirection = 'flat';
if ($lastWeekAverage > 0) {
    $trendPercentage = round((($thisWeekMinutes - $lastWeekAverage) / $lastWeekAverage) * 100);
    if ($trendPercentage > 0) $trendDirection = 'up';
    if ($trendPercentage < 0) $trendDirection = 'down';
} elseif ($thisWeekMinutes > 0) {
    $trendPercentage = 100;
    $trendDirection = 'up';
}


$firstName = explode(' ', trim($_SESSION['name']))[0];
$activePage = 'home';
$pageTitle = 'Home';
$pageHeading = 'Welcome back, ' . $firstName;
$pageSubtitle = 'Make today count.';
$pageScript = 'home-insights.js';
// Fetch data for the AI analyzer
$subjectPatterns = getSubjectPatterns($conn, $userId, 30);
$hourlyPatterns = getHourlyPatterns($conn, $userId, 30);
$behavioralPatterns = getBehavioralPatterns($conn, $userId, 30);
$upcomingPlans = getUpcomingPlansForAi($conn, $userId, $today);

$jsData = [
    'hasActiveSession' => $activeSession !== null,
    'aiData' => [
        'subjects' => $subjectPatterns,
        'hours' => $hourlyPatterns,
        'behavioral' => $behavioralPatterns,
        'totalWeeklyMinutes' => $weeklyAverage,
        'todayMinutes' => $todayMinutes,
        'upcomingPlans' => $upcomingPlans
    ]
];

// Debug line to check the data
echo "<script>console.log('PHP jsData:', " . json_encode($jsData) . ");</script>";
require __DIR__ . '/includes/header.php';
?>

<!-- Kartu statistik -->
<section class="stats-grid" aria-label="Study summary">
    <article class="stat-card">
        <div class="stat-icon mint" aria-hidden="true">◷</div>
        <div class="stat-label">Daily goal</div>
        <div class="stat-value gradient-text"><?= $todayMinutes ?><span> / <?= $dailyGoal ?> min</span></div>
        <div class="stat-note"><?= $remainingMinutes > 0 ? $remainingMinutes . ' minutes left to reach your goal' : 'Daily goal reached. Great work!' ?></div>
        <div class="progress-track"><span style="width: <?= $dailyGoalProgress ?>%"></span></div>
    </article>

    <article class="stat-card">
        <div class="stat-icon peach" aria-hidden="true">✦</div>
        <div class="stat-label">Study streak</div>
        <div class="stat-value gradient-text"><?= $streakDays ?><span> <?= $streakDays === 1 ? 'day' : 'days' ?></span></div>
        <div class="stat-note"><?= $streakDays > 0 ? 'Keep your learning streak alive!' : 'Finish a session today to start a streak.' ?></div>
    </article>

    <article class="stat-card">
        <div class="stat-icon lilac" aria-hidden="true">✦</div>
        <div class="stat-label">7-day daily average</div>
        <div class="stat-value gradient-text">
            <?= $weeklyAverage ?><span> min</span>
        </div>
        <!-- NEW: Added a trend arrow indicator -->
       <div class="stat-note <?= $trendDirection === 'up' ? 'trend-up' : ($trendDirection === 'down' ? 'trend-down' : '') ?>">
    <?php if ($trendDirection === 'up'): ?>
        <?php if ($trendPercentage > 100): ?>
            ↑ Big jump! (+<?= $thisWeekMinutes - $lastWeekAverage ?> min/day)
        <?php else: ?>
            ↑ <?= $trendPercentage ?>% vs last week
        <?php endif; ?>
    <?php elseif ($trendDirection === 'down'): ?>
        ↓ <?= abs($trendPercentage) ?>% vs last week
    <?php else: ?>
        Steady from last week
    <?php endif; ?>
</div>
    </article>
</section>

<section class="panel home-ai-recommendation" aria-labelledby="home-ai-title">
    <div class="home-ai-recommendation-copy">
        <p class="eyebrow">AI STUDY COACH</p>
        <h2 id="home-ai-title">Your study-time recommendation</h2>
        <p class="home-ai-intro" id="home-ai-intro">Get a suggestion based on your study patterns from the last 30 days.</p>
        <div class="home-ai-result" id="home-ai-result" hidden>
    <h3>Your Study Patterns</h3>
    <ul id="home-ai-patterns" class="pattern-list"></ul>
    
                <div class="home-ai-recommendation" style="background: #f4f7f6; padding: 15px; border-radius: 8px; margin-top: 15px;">
                <h4 style="margin-top: 0;">Try this next</h4>
                <p id="home-ai-rec-text" style="margin-bottom: 0;"></p>
            </div>
</div>
        <p class="home-ai-status" id="home-ai-status" role="status" aria-live="polite"></p>
        <p class="home-ai-privacy">Your 30-day study summary, including subject names, is sent to Puter only when you choose to analyze it.</p>
    </div>
    <button class="button button-primary home-ai-button" id="home-ai-analyze" type="button">
        Analyze my data <span aria-hidden="true">✦</span>
    </button>
</section>

<section class="content-grid home-content">
                <article class="panel home-focus" style="display: flex; flex-direction: column; padding: 32px; position: relative; overflow: hidden;">
                
                <!-- A subtle background glow -->
                <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); width: 300px; height: 300px; background: radial-gradient(circle, rgba(168, 230, 207, 0.15) 0%, rgba(255,255,255,0) 70%); border-radius: 50%; pointer-events: none;"></div>

                <!-- HEADER: Pushed to the top -->
                <div class="panel-heading" style="position: relative; z-index: 1; width: 100%; margin-bottom: auto; padding-bottom: 20px;">
                    <div>
                        <p class="eyebrow" style="text-align: left;">READY WHEN YOU ARE</p>
                        <h2 style="text-align: left;"><?= $activeSession ? ($activeSession['status'] === 'paused' ? 'Your session is paused' : 'Your session is in progress') : 'Make room for focus' ?></h2>
                    </div>
                    <span class="history-icon" aria-hidden="true">◷</span>
                </div>
                
                <!-- BUTTON: Centered in the remaining space -->
                <a href="timer.php" style="position: relative; z-index: 1; text-decoration: none; display: flex; flex-direction: column; align-items: center; margin-bottom: auto; margin-top: auto;">
                    <div style="width: 110px; height: 110px; background: #111; border-radius: 50%; display: flex; align-items: center; justify-content: center; box-shadow: 0 10px 25px rgba(0,0,0,0.15); transition: transform 0.2s ease, box-shadow 0.2s ease;" onmouseover="this.style.transform='scale(1.05)'; this.style.boxShadow='0 15px 35px rgba(0,0,0,0.2)';" onmouseout="this.style.transform='scale(1)'; this.style.boxShadow='0 10px 25px rgba(0,0,0,0.15)';">
                        
                        <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="<?= $activeSession ? '' : 'margin-left: 6px;' ?>">
                            <?php if ($activeSession): ?>
                                <rect x="6" y="4" width="4" height="16"></rect>
                                <rect x="14" y="4" width="4" height="16"></rect>
                            <?php else: ?>
                                <polygon points="5 3 19 12 5 21 5 3"></polygon>
                            <?php endif; ?>
                        </svg>

                    </div>
                    
                    <p style="margin-top: 20px; font-weight: 600; color: #222; font-size: 1.1em; text-align: center;">
                        <?= $activeSession ? 'Return to Timer' : 'Start Focusing' ?>
                    </p>
                    <p style="margin-top: 4px; color: #777; font-size: 0.9em; text-align: center;">
                        <?php if ($activeSession): ?>
                            You are studying <strong><?= e($activeSession['subject']) ?></strong>
                        <?php else: ?>
                            Tap to open your study timer
                        <?php endif; ?>
                    </p>
                </a>
                
                <!-- Empty spacer at the bottom to perfectly center the button -->
                <div style="height: 20px;"></div>

            </article>

    <!-- Sesi terakhir -->
    <article class="panel progress-panel">
        <div class="panel-heading">
            <div>
                <p class="eyebrow">KEEP IT GOING</p>
                <h2>Recent sessions</h2>
            </div>
            <span class="history-icon" aria-hidden="true">↗</span>
        </div>
        <?php require __DIR__ . '/includes/session_list.php'; ?>
        <div class="goal-note">
            <span aria-hidden="true">◎</span>
            <p>Your daily goal is <strong><?= $dailyGoal ?> minutes</strong>. Keep showing up for yourself.</p>
        </div>
    </article>
</section>

<a class="planner-promo" href="planner.php">
    <span class="planner-promo-icon" aria-hidden="true">▦</span>
    <span><strong>Plan your next study session</strong><small>Open your calendar, set reminders, and see your study habits.</small></span>
    <span class="planner-promo-arrow" aria-hidden="true">→</span>
</a>


<?php require __DIR__ . '/includes/footer.php'; ?>
