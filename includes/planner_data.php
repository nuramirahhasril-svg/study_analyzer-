<?php
/**
 * DATA UNTUK HALAMAN PLANNER
 *
 * Fungsi-fungsi untuk mengira kalender (hari / minggu / bulan),
 * mengambil plan belajar dari database, dan mengira jumlah menit belajar.
 * Dipakai oleh planner.php.
 */

/**
 *  tanggal yang keluar di kalender.
 
 * @return array{0: DateTimeImmutable, 1: DateTimeImmutable}
 */
function getCalendarRange(string $view, DateTimeImmutable $focusDate): array
{
    if ($view === 'day') {
        $start = $focusDate;
        $end = $start->modify('+1 day');
    } elseif ($view === 'week') {
        $start = $focusDate->modify('monday this week');
        $end = $start->modify('+7 days');
    } else {
        // Tampilan bulan: mulai dari hari isnin sebelum  1,
        //  tampilkan minggu penuh ( 7 hari).
        $monthStart = $focusDate->modify('first day of this month');
        $daysBeforeMonth = (int) $monthStart->format('N') - 1;
        $visibleDays = (int) (ceil(($daysBeforeMonth + (int) $monthStart->format('t')) / 7) * 7);
        $start = $monthStart->modify('-' . $daysBeforeMonth . ' days');
        $end = $start->modify('+' . $visibleDays . ' days');
    }
    return [$start, $end];
}

/**
 * Semua tarikh dari $start sampai sebelum $end.
 *
 * @return DateTimeImmutable[]
 */
function getDatesBetween(DateTimeImmutable $start, DateTimeImmutable $end): array
{
    $dates = [];
    foreach (new DatePeriod($start, new DateInterval('P1D'), $end) as $day) {
        $dates[] = $day;
    }
    return $dates;
}

function getPlansByDate(mysqli $conn, int $userId, DateTimeImmutable $start, DateTimeImmutable $end): array
{
    $startDate = $start->format('Y-m-d');
    $endDate = $end->format('Y-m-d');

    $query = $conn->prepare(
        'SELECT id, title, notes, plan_date, plan_time
         FROM study_plans
         WHERE user_id = ? AND plan_date >= ? AND plan_date < ?
         ORDER BY plan_date, plan_time IS NULL, plan_time, id
         LIMIT 300'
    );
    $query->bind_param('iss', $userId, $startDate, $endDate);
    $query->execute();
    $query->bind_result($id, $title, $notes, $date, $time);

    $plansByDate = [];
    while ($query->fetch()) {
        if ($date === null) {
            continue;
        }
        $plansByDate[$date][] = [
            'id' => (int) $id,
            'title' => $title,  
            'notes' => $notes,
            'date' => $date,
            'time' => $time, // null = sepanjang hari (all day)
        ];
    }
    $query->close();

    return $plansByDate;
}

function getStudyMinutesByDate(mysqli $conn, int $userId, DateTimeImmutable $start, DateTimeImmutable $end): array
{
    $startDate = $start->format('Y-m-d');
    $endDate = $end->format('Y-m-d');

    $query = $conn->prepare(
        "SELECT DATE(ended_at), SUM(elapsed_seconds)
         FROM study_sessions
         WHERE user_id = ? AND status = 'completed'
           AND ended_at >= ? AND ended_at < ?
         GROUP BY DATE(ended_at)"
    );
    $query->bind_param('iss', $userId, $startDate, $endDate);
    $query->execute();
    $query->bind_result($date, $seconds);

    $minutesByDate = [];
    while ($query->fetch()) {
        $minutesByDate[$date] = (int) floor($seconds / 60);
    }
    $query->close();

    return $minutesByDate;
}

/**
 *  untuk  "Your study habit".
 * -  bulan  → 1 batang per minggu ("Week 1", "Week 2", ...)
 * -  minggu → 1 batang per hari ("Mon", "Tue", ...)
 * -  hari   → 1 batang ("Today")
 *
 * @return list<array{label: string, minutes: int, date?: string}>
 */
function getHabitBars(string $view, DateTimeImmutable $focusDate, array $calendarDates, array $minutesByDate): array
{
    $bars = [];

    if ($view === 'month') {
        $month = $focusDate->format('Y-m');
        foreach (array_chunk($calendarDates, 7) as $weekIndex => $weekDates) {
            $weekMinutes = 0;
            foreach ($weekDates as $day) {
                // Hanya kira hari yang masuk bulan ini.
                if ($day->format('Y-m') === $month) {
                    $weekMinutes += $minutesByDate[$day->format('Y-m-d')] ?? 0;
                }
            }
            $bars[] = ['label' => 'Week ' . ($weekIndex + 1), 'minutes' => $weekMinutes];
        }
        return $bars;
    }

    $days = $view === 'day' ? [$focusDate] : $calendarDates;
    foreach ($days as $day) {
        $date = $day->format('Y-m-d');
        $bars[] = [
            'label' => $view === 'day' ? 'Today' : $day->format('D'),
            'date' => $date,
            'minutes' => $minutesByDate[$date] ?? 0,
        ];
    }
    return $bars;
}

/**
 * plan belajar yang akan datang ( dari sekarang).
 * 'timestamp' diisi kalau rencana ada jam ( untuk countdown live di JavaScript).
 */
function getUpcomingPlans(mysqli $conn, int $userId, DateTimeImmutable $today): array
{
    $query = $conn->prepare(
        "SELECT title, plan_date, plan_time,
                IF(plan_time IS NULL, NULL, UNIX_TIMESTAMP(CONCAT(plan_date, ' ', plan_time)))
         FROM study_plans
         WHERE user_id = ? AND (
            plan_date > CURDATE()
            OR (plan_date = CURDATE() AND (plan_time IS NULL OR plan_time >= CURTIME()))
         )
         ORDER BY plan_date, plan_time IS NULL, plan_time, id"
    );
    $query->bind_param('i', $userId);
    $query->execute();
    $query->bind_result($title, $date, $time, $timestamp);

    $plans = [];
while ($query->fetch()) {
    // bind_result() gives these as string|null; narrow before use.
    if ($date === null) {
        continue;
    }

    $parsedDate = parseDate($date);          // ?DateTimeImmutable
    if ($parsedDate === null) {
        continue;                            // skip rows with unusable dates
    }

    $plans[] = [
        'title' => $title ?? '',
        'date' => $date,
        'time' => $time,                     // null = all day
        'timestamp' => $timestamp === null ? null : (int) $timestamp,
        'days_until' => (int) $today->diff($parsedDate)->days,
    ];
}
$query->close();

    return $plans;
}

/**
 * Dapatkan tarikh sebelum dan berikut untuk kalender.
 * @return array{0: DateTimeImmutable, 1: DateTimeImmutable}
 */
function getPreviousAndNextDate(string $view, DateTimeImmutable $focusDate): array
{
    if ($view === 'day') {
        return [$focusDate->modify('-1 day'), $focusDate->modify('+1 day')];
    }
    if ($view === 'week') {
        return [$focusDate->modify('-7 days'), $focusDate->modify('+7 days')];
    }

    // Tampilan bulan: pindah ke bulan sebelumnya / berikutnya, tapi tetap kat tarikh yang sama.
    // Kalau tarikh tidak ada (contoh 31 → Februari), pakai tanggal terakhir bulan itu.
    $dayOfMonth = (int) $focusDate->format('j');
    $result = [];
    foreach (['previous', 'next'] as $direction) {
        $month = $focusDate->modify('first day of ' . $direction . ' month');
        $result[] = $month->setDate(
            (int) $month->format('Y'),
            (int) $month->format('n'),
            min($dayOfMonth, (int) $month->format('t'))
        );
    }
    return $result;
}


function getPeriodLabel(string $view, DateTimeImmutable $start, DateTimeImmutable $end, DateTimeImmutable $focusDate): string
{
    if ($view === 'day') {
        return $focusDate->format('l, F j, Y');
    }
    if ($view === 'week') {
        return $start->format('M j') . ' – ' . $end->modify('-1 day')->format('M j, Y');
    }
    return $focusDate->format('F Y');
}
