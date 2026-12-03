<?php

require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/study_stats.php';
requireLogin();

// ----- 1. Ambil data dari database -----
$userId = currentUserId();
$today = getToday($conn);

$preferences = getStudyPreferences($conn, $userId);
$dailyGoal = $preferences['daily_goal'];
$todayMinutes = getMinutesStudiedToday($conn, $userId);
$dailyGoalProgress = min(100, (int) round($todayMinutes / max(1, $dailyGoal) * 100));
$weeklyAverage = getWeeklyAverageMinutes($conn, $userId);
$recentSessions = getRecentSessions($conn, $userId);
$patterns = getBehavioralPatterns($conn, $userId, 30);

// ----- 2. Tampilkan halaman -----
$activePage = 'progress';
$pageTitle = 'Your progress';
$pageSubtitle = 'Keep going';
require __DIR__ . '/includes/header.php';
?>

<section class="progress-overview" aria-label="Your weekly progress">
    <div class="progress-summary-grid">
        <article class="stat-card">
            <div class="stat-icon mint" aria-hidden="true">◷</div>
            <div class="stat-label">Studied today</div>
            <div class="stat-value"><?= $todayMinutes ?><span> min</span></div>
            <div class="stat-note">of your <?= $dailyGoal ?> min daily goal</div>
            <div class="progress-track"><span style="width: <?= $dailyGoalProgress ?>%"></span></div>
        </article>
        <article class="stat-card">
            <div class="stat-icon lilac" aria-hidden="true">✦</div>
            <div class="stat-label">7-day daily average</div>
            <div class="stat-value"><?= $weeklyAverage ?><span> min</span></div>
            <div class="stat-note">Your last seven days of study</div>
        </article>
    </div>

    <article class="panel history-panel">
        <div class="panel-heading">
            <div><p class="eyebrow">KEEP IT GOING</p><h2>Recent sessions</h2></div>
        </div>
        <?php require __DIR__ . '/includes/session_list.php'; ?>
    </article>

        <!-- Study Habit Chart (Moved from Planner) -->
            <!-- Behavioral Patterns (Fulfills AI Analyzer Objective) -->
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-top: 24px;">
            
            <!-- Time of Day Chart -->
            <article class="panel habit-panel">
                <div class="panel-heading">
                    <div><p class="eyebrow">BEHAVIORAL PATTERN</p><h2>When do you focus best?</h2></div>
                </div>
                <div style="display: flex; flex-direction: column; gap: 16px; margin-top: 20px;">
                    <?php 
                    $timeData = $patterns['by_time'] ?? [];
                    $maxTime = max(array_merge([1], array_values($timeData))); 
                    
                    foreach (['Morning', 'Afternoon', 'Evening', 'Night'] as $time):
                        $mins = $timeData[$time] ?? 0;
                        $width = ($maxTime > 0) ? ($mins / $maxTime) * 100 : 0;
                    ?>
                    <div>
                        <div style="display: flex; justify-content: space-between; font-size: 0.9em; margin-bottom: 4px;">
                            <strong><?= $time ?></strong>
                            <span><?= $mins ?>m</span>
                        </div>
                        <div style="width: 100%; background: #eee; height: 12px; border-radius: 6px; overflow: hidden;">
                            <div style="width: <?= $width ?>%; background: #000000; height: 100%; border-radius: 6px;"></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </article>

            <!-- Day of Week Chart -->
            <article class="panel habit-panel">
                <div class="panel-heading">
                    <div><p class="eyebrow">BEHAVIORAL PATTERN</p><h2>Your most active days</h2></div>
                </div>
                <div style="display: flex; align-items: flex-end; justify-content: space-between; height: 150px; margin-top: 20px; padding-bottom: 10px; border-bottom: 2px solid #eee;">
                    <?php 
                    $dayData = $patterns['by_day'] ?? [];
                    $maxDay = max(array_merge([1], array_values($dayData))); 
                    $daysOrder = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
                    
                    foreach ($daysOrder as $day):
                        $mins = $dayData[$day] ?? 0;
                        $height = ($maxDay > 0) ? ($mins / $maxDay) * 100 : 0;
                    ?>
                    <div style="display: flex; flex-direction: column; align-items: center; flex: 1;">
                        <span style="font-size: 0.75em; color: #666; margin-bottom: 6px;"><?= $mins > 0 ? $mins.'m' : '' ?></span>
                        <div style="width: 20px; background: <?= $mins > 0 ? '#000000' : '#f0f0f0' ?>; height: <?= max(4, $height) ?>px; border-radius: 4px;"></div>
                        <span style="font-size: 0.8em; margin-top: 8px; color: #333;"><?= substr($day, 0, 3) ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </article>

        </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
