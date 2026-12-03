<?php
if (empty($recentSessions)) {
    echo '<p class="empty-state">No recent sessions yet.</p>';
    return;
}

$currentDate = null;
$today = date('Y-m-d');
$yesterday = date('Y-m-d', strtotime('-1 day'));
?>

<div class="session-list" style="max-height: 400px; overflow-y: auto; padding-right: 10px;">
    <?php foreach ($recentSessions as $session): ?>
        <?php 
            // Check if the date changed. If so, print a new header!
            if ($session['date'] !== $currentDate): 
                $currentDate = $session['date'];
                
                // Format the header text
                if ($currentDate === $today) {
                    $headerText = 'Today';
                } elseif ($currentDate === $yesterday) {
                    $headerText = 'Yesterday';
                } else {
                    $headerText = date('M j, Y', strtotime($currentDate)); // e.g., Nov 29, 2023
                }
        ?>
            <div class="session-date-header" style="font-size: 0.85em; text-transform: uppercase; color: #888; margin: 20px 0 10px 0; font-weight: bold; letter-spacing: 0.5px;">
                <?= $headerText ?>
            </div>
        <?php endif; ?>

        <!-- The actual session item -->
        <div class="session-item" style="display: flex; justify-content: space-between; align-items: center; padding: 12px 0; border-bottom: 1px solid #eee;">
            <div style="display: flex; align-items: center; gap: 12px;">
                <span class="stat-icon mint" aria-hidden="true" style="width: 32px; height: 32px; font-size: 14px;">✦</span>
                <div>
                    <strong style="display: block; color: #222; font-size: 0.95em;"><?= e($session['subject']) ?></strong>
                    <span style="font-size: 0.8em; color: #777;"><?= date('g:i A', strtotime($session['ended_at'])) ?></span>
                </div>
            </div>
            <span style="font-weight: bold; color: #444; font-size: 0.9em;"><?= $session['minutes'] ?>m</span>
        </div>
    <?php endforeach; ?>
</div>