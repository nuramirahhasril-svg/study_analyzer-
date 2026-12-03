<?php
/**
 *  TIMER (start / pause / resume / finish / cancel)
 *
 * pakai oleh DUA pintu masuk:
 *   - api/timer.php         → website (login pakai session + CSRF)
 *   - api/mobile/timer.php  → aplikasi Android (login pakai token)
 * Jadi  timer tulis sekali kat sini.
 *
 * Cara simpan waktu kat table study_sessions:
 *   elapsed_seconds → saat yang sudah "ditabung" (diperbarui bila pause/finish)
 *   running_since   → bila sesi terakhir di-start/resume (NULL kalau sedang pause)
 *   Total waktu belajar = elapsed_seconds + (sekarang - running_since)
 *
 * yg perlu: includes/functions.php dan includes/study_stats.php sudah di-include.
 */

/** Batalkan  database lalu send pesan error. */
function rollbackWithError(mysqli $conn, int $status, string $error): void
{
    $conn->rollback();
    jsonResponse($status, ['error' => $error]);
}


function handleTimerAction(mysqli $conn, int $userId, array $input): void
{
    $action = $input['action'] ?? '';

    try {
    
        $conn->begin_transaction();

        $userLock = $conn->prepare('SELECT id FROM users WHERE id = ? FOR UPDATE');
        $userLock->bind_param('i', $userId);
        $userLock->execute();
        $userLock->store_result();
        $userExists = $userLock->num_rows === 1;
        $userLock->close();
        if (!$userExists) {
            rollbackWithError($conn, 401, 'Your account could not be found. Please log in again.');
        }

        if ($action === 'start') {
            $subject = trim((string) ($input['subject'] ?? ''));
            $plannedSeconds = filter_var($input['duration_seconds'] ?? null, FILTER_VALIDATE_INT);

            if (preg_match('/^.{1,100}$/us', $subject) !== 1 ||
                $plannedSeconds === false || $plannedSeconds < 1 || $plannedSeconds > 7200) {
                rollbackWithError($conn, 422, 'Enter a subject and a duration between 1 and 120 minutes.');
            }

            $active = $conn->prepare(
                "SELECT id FROM study_sessions
                 WHERE user_id = ? AND status IN ('running', 'paused')
                 LIMIT 1 FOR UPDATE"
            );
            $active->bind_param('i', $userId);
            $active->execute();
            $active->store_result();
            $hasActiveSession = $active->num_rows > 0;
            $active->close();
            if ($hasActiveSession) {
                rollbackWithError($conn, 409, 'Finish or resume your current study session first.');
            }

            $insert = $conn->prepare(
                "INSERT INTO study_sessions
                    (user_id, subject, planned_seconds, status, started_at, running_since)
                 VALUES (?, ?, ?, 'running', NOW(), NOW())"
            );
            $insert->bind_param('isi', $userId, $subject, $plannedSeconds);
            $insert->execute();
            $sessionId = $conn->insert_id;
            $insert->close();
            $conn->commit();

            jsonResponse(200, [
                'message' => 'Your study session has started.',
                'session' => [
                    'id' => $sessionId,
                    'subject' => $subject,
                    'planned_seconds' => $plannedSeconds,
                    'elapsed_seconds' => 0,
                    'status' => 'running',
                ],
            ]);
        }

        if (!in_array($action, ['pause', 'resume', 'finish', 'cancel'], true)) {
            rollbackWithError($conn, 422, 'Choose a valid timer action.');
        }

    
        $active = $conn->prepare(
            "SELECT id, planned_seconds, elapsed_seconds, status,
                    TIMESTAMPDIFF(SECOND, running_since, NOW()) AS running_seconds
             FROM study_sessions
             WHERE user_id = ? AND status IN ('running', 'paused')
             ORDER BY id DESC LIMIT 1 FOR UPDATE"
        );
        $active->bind_param('i', $userId);
        $active->execute();
        $active->bind_result($sessionId, $plannedSeconds, $savedSeconds, $status, $runningSeconds);
        $found = $active->fetch();
        $active->close();
        if (!$found) {
            rollbackWithError($conn, 404, 'There is no active study session.');
        }

        if ($action === 'pause' && $status !== 'running') {
            rollbackWithError($conn, 409, 'This session is already paused.');
        }
        if ($action === 'resume' && $status !== 'paused') {
            rollbackWithError($conn, 409, 'This session is already running.');
        }

        $totalSeconds = countStudiedSeconds(
            (int) $savedSeconds,
            $status === 'running' ? max(0, (int) $runningSeconds) : null
        );
        $studiedSeconds = min($totalSeconds, $plannedSeconds);
        $overtimeSeconds = $totalSeconds - $studiedSeconds;

        if ($action === 'pause') {
            $update = $conn->prepare(
                "UPDATE study_sessions
                 SET elapsed_seconds = ?, status = 'paused', running_since = NULL
                 WHERE id = ? AND user_id = ?"
            );
            $update->bind_param('iii', $studiedSeconds, $sessionId, $userId);
            $message = 'Your session is paused.';

        } elseif ($action === 'resume') {
            $update = $conn->prepare(
                "UPDATE study_sessions
                 SET status = 'running', running_since = NOW()
                 WHERE id = ? AND user_id = ?"
            );
            $update->bind_param('ii', $sessionId, $userId);
            $message = 'Your session has resumed.';

        } elseif ($action === 'finish') {
            $update = $conn->prepare(
                "UPDATE study_sessions
                 SET elapsed_seconds = ?, status = 'completed', running_since = NULL,
                     ended_at = DATE_SUB(NOW(), INTERVAL ? SECOND)
                 WHERE id = ? AND user_id = ?"
            );
            $update->bind_param('iiii', $studiedSeconds, $overtimeSeconds, $sessionId, $userId);
            $message = 'Your study session is saved. Nice work!';

        } else { // cancel
            $update = $conn->prepare(
                "UPDATE study_sessions
                 SET status = 'cancelled', running_since = NULL, ended_at = NOW()
                 WHERE id = ? AND user_id = ?"
            );
            $update->bind_param('ii', $sessionId, $userId);
            $message = 'Your study session was cancelled.';
        }

        $update->execute();
        $update->close();
        $conn->commit();
        jsonResponse(200, ['message' => $message]);
    } catch (mysqli_sql_exception $e) {
        $conn->rollback();
        error_log('Study timer action failed: ' . $e->getMessage());
        jsonResponse(500, ['error' => 'The timer could not be saved. Please try again.']);
    }
}
