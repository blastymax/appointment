<?php
require_once 'config.php';
requireLogin();

// Get month/year to display
$month = isset($_GET['month']) ? (int)$_GET['month'] : (int)date('m');
$year  = isset($_GET['year'])  ? (int)$_GET['year']  : (int)date('Y');

// Clamp valid range
if ($month < 1)  { $month = 12; $year--; }
if ($month > 12) { $month = 1;  $year++; }

// Fetch appointments for this user in this month
$stmt = $pdo->prepare("
    SELECT a.appointment_date, a.appointment_time, a.status, s.name as service_name
    FROM appointments a
    JOIN services s ON a.service_id = s.id
    WHERE a.user_id = ? AND MONTH(a.appointment_date) = ? AND YEAR(a.appointment_date) = ?
");
$stmt->execute([$_SESSION['user_id'], $month, $year]);
$appointments = $stmt->fetchAll();

// Group appointments by date
$apptByDate = [];
foreach ($appointments as $appt) {
    $apptByDate[$appt['appointment_date']][] = $appt;
}

// Calendar math
$firstDay     = mktime(0, 0, 0, $month, 1, $year);
$daysInMonth  = (int)date('t', $firstDay);
$startWeekday = (int)date('w', $firstDay); // 0=Sun
$today        = date('Y-m-d');
$monthName    = date('F Y', $firstDay);
$prevMonth    = $month - 1; $prevYear = $year;
$nextMonth    = $month + 1; $nextYear = $year;
if ($prevMonth < 1)  { $prevMonth = 12; $prevYear--; }
if ($nextMonth > 12) { $nextMonth = 1;  $nextYear++; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MediBook – Calendar</title>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;600;700&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        :root {
            --teal:       #0d7377;
            --teal-light: #14a085;
            --teal-dark:  #0a5c60;
            --cream:      #faf8f4;
            --white:      #ffffff;
            --text:       #1a2332;
            --text-muted: #6b7a8d;
            --border:     #e2e8f0;
            --today-bg:   #0d7377;
            --has-appt:   #e6f7f7;
        }
        body {
            font-family: 'DM Sans', sans-serif;
            background: var(--cream);
            color: var(--text);
            min-height: 100vh;
        }

        /* Navbar */
        nav {
            background: var(--white);
            border-bottom: 1px solid var(--border);
            padding: 0 40px;
            display: flex; align-items: center; justify-content: space-between;
            height: 64px; position: sticky; top: 0; z-index: 100;
            box-shadow: 0 2px 12px rgba(0,0,0,0.05);
        }
        .nav-brand {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.6rem; font-weight: 700; color: var(--teal);
            text-decoration: none;
        }
        .nav-links { display: flex; align-items: center; gap: 4px; }
        .nav-links a {
            padding: 8px 16px; border-radius: 8px; text-decoration: none;
            font-size: 0.88rem; font-weight: 500; color: var(--text-muted); transition: all 0.2s;
        }
        .nav-links a:hover    { background: var(--cream); color: var(--text); }
        .nav-links a.active   { background: rgba(13,115,119,0.1); color: var(--teal); }
        .nav-links a.nav-logout { color: #e53e3e; margin-left: 8px; }
        .nav-links a.nav-logout:hover { background: #fff5f5; }
        .nav-user { font-size: 0.82rem; color: var(--text-muted); margin-right: 8px; }

        /* Page header */
        .page-header {
            background: linear-gradient(135deg, var(--teal-dark), var(--teal-light));
            color: white; padding: 48px 40px 52px; position: relative; overflow: hidden;
        }
        .page-header::after {
            content: '📅'; position: absolute; right: 60px; top: 50%;
            transform: translateY(-50%); font-size: 6rem; opacity: 0.12;
        }
        .page-header h1 {
            font-family: 'Cormorant Garamond', serif;
            font-size: 2.4rem; font-weight: 700; margin-bottom: 8px;
        }
        .page-header p { font-size: 0.95rem; opacity: 0.8; }

        /* Main */
        .main {
            max-width: 900px; margin: 0 auto; padding: 40px 24px;
        }

        /* Calendar card */
        .calendar-card {
            background: var(--white);
            border-radius: 20px;
            box-shadow: 0 4px 24px rgba(0,0,0,0.07);
            overflow: hidden;
            animation: fadeUp 0.5s ease;
        }
        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(16px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        /* Calendar nav */
        .cal-nav {
            display: flex; align-items: center; justify-content: space-between;
            padding: 24px 28px;
            border-bottom: 1px solid var(--border);
        }
        .cal-nav h2 {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.6rem; font-weight: 700; color: var(--text);
        }
        .cal-nav-btns { display: flex; gap: 8px; }
        .cal-btn {
            padding: 8px 18px; border-radius: 8px;
            background: var(--cream); border: 1.5px solid var(--border);
            color: var(--text); font-family: 'DM Sans', sans-serif;
            font-size: 0.88rem; font-weight: 500; cursor: pointer;
            text-decoration: none; transition: all 0.2s;
        }
        .cal-btn:hover { background: var(--teal); color: white; border-color: var(--teal); }
        .cal-btn.today-btn {
            background: var(--teal); color: white; border-color: var(--teal);
        }

        /* Day labels */
        .cal-days-header {
            display: grid; grid-template-columns: repeat(7, 1fr);
            background: var(--cream);
        }
        .cal-day-label {
            text-align: center; padding: 12px 4px;
            font-size: 0.75rem; font-weight: 500;
            color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.8px;
        }

        /* Grid */
        .cal-grid {
            display: grid; grid-template-columns: repeat(7, 1fr);
            border-left: 1px solid var(--border);
            border-top: 1px solid var(--border);
        }
        .cal-cell {
            min-height: 90px; padding: 8px;
            border-right: 1px solid var(--border);
            border-bottom: 1px solid var(--border);
            position: relative; transition: background 0.2s;
        }
        .cal-cell.empty { background: #fafafa; }
        .cal-cell.past  { background: #fafafa; }
        .cal-cell.has-appt { background: var(--has-appt); }
        .cal-cell.bookable:hover { background: rgba(13,115,119,0.05); cursor: pointer; }
        .cal-cell.today .day-num {
            background: var(--teal); color: white;
            border-radius: 50%; width: 28px; height: 28px;
            display: flex; align-items: center; justify-content: center;
        }

        .day-num {
            font-size: 0.88rem; font-weight: 500; color: var(--text);
            width: 28px; height: 28px;
            display: flex; align-items: center; justify-content: center;
            margin-bottom: 4px;
        }
        .past .day-num { color: #c0c8d4; }

        .appt-chip {
            background: var(--teal); color: white;
            border-radius: 4px; padding: 2px 6px;
            font-size: 0.7rem; font-weight: 500;
            margin-bottom: 2px; display: block;
            white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
            cursor: default;
        }
        .appt-chip.confirmed { background: #38a169; }
        .appt-chip.cancelled { background: #e53e3e; }
        .appt-chip.completed { background: #718096; }

        .book-link {
            position: absolute; inset: 0;
            display: flex; align-items: flex-end; justify-content: flex-end;
            padding: 6px; opacity: 0; transition: opacity 0.2s;
            text-decoration: none;
        }
        .cal-cell.bookable:hover .book-link { opacity: 1; }
        .book-link span {
            background: var(--teal); color: white;
            border-radius: 6px; padding: 3px 8px; font-size: 0.72rem; font-weight: 500;
        }

        /* Legend */
        .legend {
            display: flex; gap: 20px; padding: 18px 28px;
            border-top: 1px solid var(--border); flex-wrap: wrap;
        }
        .legend-item {
            display: flex; align-items: center; gap: 8px;
            font-size: 0.8rem; color: var(--text-muted);
        }
        .legend-dot {
            width: 12px; height: 12px; border-radius: 3px;
        }

        /* Book CTA */
        .book-cta {
            background: var(--white); border-radius: 16px;
            padding: 24px 28px; margin-top: 20px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.06);
            display: flex; align-items: center; justify-content: space-between;
            gap: 16px;
        }
        .book-cta p { font-size: 0.95rem; color: var(--text-muted); }
        .book-cta strong { display: block; font-size: 1.05rem; color: var(--text); margin-bottom: 4px; }
        .btn-primary {
            padding: 12px 28px;
            background: linear-gradient(135deg, var(--teal), var(--teal-light));
            color: white; border-radius: 10px; text-decoration: none;
            font-size: 0.9rem; font-weight: 500; white-space: nowrap;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .btn-primary:hover {
            transform: translateY(-1px);
            box-shadow: 0 8px 24px rgba(13,115,119,0.3);
        }

        @media (max-width: 600px) {
            nav { padding: 0 16px; }
            .page-header { padding: 32px 20px 36px; }
            .main { padding: 20px 12px; }
            .cal-cell { min-height: 60px; padding: 4px; }
            .nav-user { display: none; }
            .book-cta { flex-direction: column; align-items: flex-start; }
        }
    </style>
</head>
<body>

<nav>
    <a href="services.php" class="nav-brand">🏥 MediBook</a>
    <div class="nav-links">
        <span class="nav-user">👤 <?= htmlspecialchars($_SESSION['user_name']) ?></span>
        <a href="services.php">Services</a>
        <a href="calendar.php" class="active">Calendar</a>
        <a href="history.php">History</a>
        <a href="profile.php">Profile</a>
        <a href="logout.php" class="nav-logout">Logout</a>
    </div>
</nav>

<div class="page-header">
    <h1>My Calendar</h1>
    <p>View and manage your appointments by date</p>
</div>

<div class="main">
    <div class="calendar-card">

        <!-- Month navigation -->
        <div class="cal-nav">
            <h2><?= $monthName ?></h2>
            <div class="cal-nav-btns">
                <a href="calendar.php?month=<?= $prevMonth ?>&year=<?= $prevYear ?>" class="cal-btn">← Prev</a>
                <a href="calendar.php" class="cal-btn today-btn">Today</a>
                <a href="calendar.php?month=<?= $nextMonth ?>&year=<?= $nextYear ?>" class="cal-btn">Next →</a>
            </div>
        </div>

        <!-- Day labels -->
        <div class="cal-days-header">
            <?php foreach (['Sun','Mon','Tue','Wed','Thu','Fri','Sat'] as $d): ?>
                <div class="cal-day-label"><?= $d ?></div>
            <?php endforeach; ?>
        </div>

        <!-- Calendar grid -->
        <div class="cal-grid">
            <?php
            // Empty cells before first day
            for ($e = 0; $e < $startWeekday; $e++):
            ?>
                <div class="cal-cell empty"></div>
            <?php endfor; ?>

            <?php for ($day = 1; $day <= $daysInMonth; $day++):
                $dateStr  = sprintf('%04d-%02d-%02d', $year, $month, $day);
                $isToday  = ($dateStr === $today);
                $isPast   = ($dateStr < $today);
                $hasAppt  = isset($apptByDate[$dateStr]);
                $classes  = 'cal-cell';
                if ($isToday)  $classes .= ' today';
                if ($isPast)   $classes .= ' past';
                if ($hasAppt)  $classes .= ' has-appt';
                if (!$isPast)  $classes .= ' bookable';
            ?>
                <div class="<?= $classes ?>">
                    <div class="day-num"><?= $day ?></div>
                    <?php if ($hasAppt): ?>
                        <?php foreach ($apptByDate[$dateStr] as $a): ?>
                            <span class="appt-chip <?= $a['status'] ?>" title="<?= htmlspecialchars($a['service_name']) ?> – <?= substr($a['appointment_time'], 0, 5) ?>">
                                <?= substr($a['appointment_time'], 0, 5) ?> <?= htmlspecialchars(substr($a['service_name'], 0, 10)) ?>
                            </span>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    <?php if (!$isPast): ?>
                        <a href="book.php?date=<?= $dateStr ?>" class="book-link"><span>+ Book</span></a>
                    <?php endif; ?>
                </div>
            <?php endfor; ?>
        </div>

        <!-- Legend -->
        <div class="legend">
            <div class="legend-item"><div class="legend-dot" style="background:var(--teal)"></div> Pending</div>
            <div class="legend-item"><div class="legend-dot" style="background:#38a169"></div> Confirmed</div>
            <div class="legend-item"><div class="legend-dot" style="background:#e53e3e"></div> Cancelled</div>
            <div class="legend-item"><div class="legend-dot" style="background:#718096"></div> Completed</div>
            <div class="legend-item"><div class="legend-dot" style="background:var(--has-appt);border:1px solid #b2dfdb"></div> Has appointment</div>
        </div>
    </div>

    <!-- Quick book CTA -->
    <div class="book-cta">
        <div>
            <strong>Ready to book?</strong>
            <p>Click any future date on the calendar, or go to Services to choose first.</p>
        </div>
        <a href="services.php" class="btn-primary">Browse Services →</a>
    </div>
</div>

</body>
</html>
