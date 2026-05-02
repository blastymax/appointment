<?php
require_once 'config.php';
requireLogin();

// Handle cancel
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_id'])) {
    $cancelId = (int)$_POST['cancel_id'];
    $stmt = $pdo->prepare("
        UPDATE appointments SET status = 'cancelled'
        WHERE id = ? AND user_id = ? AND status = 'pending'
    ");
    $stmt->execute([$cancelId, $_SESSION['user_id']]);
    setFlash('success', 'Appointment cancelled successfully.');
    header("Location: history.php");
    exit;
}

$flash = getFlash();

// Fetch filter
$filter = $_GET['filter'] ?? 'all';
$allowed = ['all','pending','confirmed','cancelled','completed'];
if (!in_array($filter, $allowed)) $filter = 'all';

$sql = "
    SELECT a.*, s.name as service_name, s.icon, s.duration_minutes, s.price
    FROM appointments a
    JOIN services s ON a.service_id = s.id
    WHERE a.user_id = ?
";
if ($filter !== 'all') $sql .= " AND a.status = '$filter'";
$sql .= " ORDER BY a.appointment_date DESC, a.appointment_time DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute([$_SESSION['user_id']]);
$appointments = $stmt->fetchAll();

// Count by status
$counts = $pdo->prepare("
    SELECT status, COUNT(*) as cnt FROM appointments WHERE user_id = ? GROUP BY status
");
$counts->execute([$_SESSION['user_id']]);
$statusCounts = ['all' => 0, 'pending' => 0, 'confirmed' => 0, 'cancelled' => 0, 'completed' => 0];
foreach ($counts->fetchAll() as $row) {
    $statusCounts[$row['status']] = $row['cnt'];
    $statusCounts['all'] += $row['cnt'];
}

$today = date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MediBook – History</title>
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
        }
        body { font-family: 'DM Sans', sans-serif; background: var(--cream); color: var(--text); min-height: 100vh; }

        nav {
            background: var(--white); border-bottom: 1px solid var(--border);
            padding: 0 40px; display: flex; align-items: center;
            justify-content: space-between; height: 64px;
            position: sticky; top: 0; z-index: 100;
            box-shadow: 0 2px 12px rgba(0,0,0,0.05);
        }
        .nav-brand { font-family: 'Cormorant Garamond', serif; font-size: 1.6rem; font-weight: 700; color: var(--teal); text-decoration: none; }
        .nav-links { display: flex; align-items: center; gap: 4px; }
        .nav-links a { padding: 8px 16px; border-radius: 8px; text-decoration: none; font-size: 0.88rem; font-weight: 500; color: var(--text-muted); transition: all 0.2s; }
        .nav-links a:hover  { background: var(--cream); color: var(--text); }
        .nav-links a.active { background: rgba(13,115,119,0.1); color: var(--teal); }
        .nav-links a.nav-logout { color: #e53e3e; margin-left: 8px; }
        .nav-links a.nav-logout:hover { background: #fff5f5; }
        .nav-user { font-size: 0.82rem; color: var(--text-muted); margin-right: 8px; }

        .page-header {
            background: linear-gradient(135deg, var(--teal-dark), var(--teal-light));
            color: white; padding: 48px 40px 52px; position: relative; overflow: hidden;
        }
        .page-header::after { content: '📋'; position: absolute; right: 60px; top: 50%; transform: translateY(-50%); font-size: 6rem; opacity: 0.12; }
        .page-header h1 { font-family: 'Cormorant Garamond', serif; font-size: 2.4rem; font-weight: 700; margin-bottom: 8px; }
        .page-header p { font-size: 0.95rem; opacity: 0.8; }

        .main { max-width: 900px; margin: 0 auto; padding: 40px 24px; }

        .alert { padding: 14px 18px; border-radius: 10px; font-size: 0.88rem; margin-bottom: 24px; display: flex; align-items: center; gap: 10px; }
        .alert-success { background: #f0fff4; color: #38a169; border-left: 3px solid #38a169; }

        /* Stats row */
        .stats-row { display: flex; gap: 14px; margin-bottom: 28px; flex-wrap: wrap; }
        .stat-card {
            background: var(--white); border-radius: 12px; padding: 16px 20px;
            flex: 1; min-width: 120px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            border: 1.5px solid var(--border); text-align: center;
        }
        .stat-num { font-family: 'Cormorant Garamond', serif; font-size: 2rem; font-weight: 700; color: var(--teal); line-height: 1; }
        .stat-label { font-size: 0.75rem; color: var(--text-muted); margin-top: 4px; text-transform: uppercase; letter-spacing: 0.5px; }

        /* Filter tabs */
        .filter-tabs { display: flex; gap: 8px; margin-bottom: 24px; flex-wrap: wrap; }
        .filter-tab {
            padding: 8px 16px; border-radius: 20px; text-decoration: none;
            font-size: 0.84rem; font-weight: 500; color: var(--text-muted);
            background: var(--white); border: 1.5px solid var(--border);
            transition: all 0.2s;
        }
        .filter-tab:hover { border-color: var(--teal); color: var(--teal); }
        .filter-tab.active { background: var(--teal); color: white; border-color: var(--teal); }
        .filter-tab .badge {
            background: rgba(255,255,255,0.3); border-radius: 10px;
            padding: 1px 7px; font-size: 0.75rem; margin-left: 4px;
        }
        .filter-tab:not(.active) .badge { background: var(--cream); color: var(--text-muted); }

        /* Appointment list */
        .appt-list { display: flex; flex-direction: column; gap: 14px; }

        .appt-card {
            background: var(--white); border-radius: 16px;
            padding: 22px 24px; box-shadow: 0 2px 12px rgba(0,0,0,0.05);
            border: 1.5px solid var(--border);
            display: flex; align-items: center; gap: 20px;
            animation: fadeUp 0.4s ease both;
            transition: box-shadow 0.2s;
        }
        .appt-card:hover { box-shadow: 0 6px 24px rgba(0,0,0,0.09); }

        @keyframes fadeUp { from { opacity:0; transform:translateY(12px); } to { opacity:1; transform:translateY(0); } }

        .appt-icon {
            width: 52px; height: 52px; border-radius: 12px; flex-shrink: 0;
            background: linear-gradient(135deg, rgba(13,115,119,0.1), rgba(20,160,133,0.1));
            display: flex; align-items: center; justify-content: center; font-size: 1.5rem;
        }
        .appt-info { flex: 1; }
        .appt-name { font-weight: 600; font-size: 1rem; color: var(--text); margin-bottom: 4px; }
        .appt-meta { display: flex; gap: 16px; flex-wrap: wrap; }
        .appt-meta span { font-size: 0.82rem; color: var(--text-muted); display: flex; align-items: center; gap: 4px; }

        .appt-right { display: flex; flex-direction: column; align-items: flex-end; gap: 10px; }

        /* Status badges */
        .badge-status {
            padding: 4px 12px; border-radius: 20px; font-size: 0.78rem; font-weight: 500;
        }
        .badge-pending   { background: #fffbeb; color: #d97706; border: 1px solid #fde68a; }
        .badge-confirmed { background: #f0fff4; color: #38a169; border: 1px solid #9ae6b4; }
        .badge-cancelled { background: #fff5f5; color: #e53e3e; border: 1px solid #feb2b2; }
        .badge-completed { background: #f7fafc; color: #718096; border: 1px solid #e2e8f0; }

        /* Cancel button */
        .btn-cancel {
            padding: 6px 14px; border-radius: 8px; font-size: 0.8rem; font-weight: 500;
            background: transparent; border: 1.5px solid #feb2b2; color: #e53e3e;
            cursor: pointer; font-family: 'DM Sans', sans-serif; transition: all 0.2s;
        }
        .btn-cancel:hover { background: #fff5f5; }

        /* Empty state */
        .empty-state { text-align: center; padding: 80px 20px; color: var(--text-muted); }
        .empty-state .icon { font-size: 3.5rem; margin-bottom: 16px; }
        .empty-state h3 { font-family: 'Cormorant Garamond', serif; font-size: 1.5rem; color: var(--text); margin-bottom: 8px; }
        .empty-state p { font-size: 0.9rem; margin-bottom: 20px; }
        .btn-primary {
            display: inline-block; padding: 12px 28px;
            background: linear-gradient(135deg, var(--teal), var(--teal-light));
            color: white; border-radius: 10px; text-decoration: none;
            font-size: 0.9rem; font-weight: 500; transition: transform 0.2s;
        }
        .btn-primary:hover { transform: translateY(-1px); }

        @media (max-width: 600px) {
            nav { padding: 0 16px; }
            .page-header { padding: 32px 20px 36px; }
            .main { padding: 20px 12px; }
            .appt-card { flex-wrap: wrap; }
            .appt-right { align-items: flex-start; flex-direction: row; }
            .nav-user { display: none; }
        }
    </style>
</head>
<body>

<nav>
    <a href="services.php" class="nav-brand">🏥 MediBook</a>
    <div class="nav-links">
        <span class="nav-user">👤 <?= htmlspecialchars($_SESSION['user_name']) ?></span>
        <a href="services.php">Services</a>
        <a href="calendar.php">Calendar</a>
        <a href="history.php" class="active">History</a>
        <a href="profile.php">Profile</a>
        <a href="logout.php" class="nav-logout">Logout</a>
    </div>
</nav>

<div class="page-header">
    <h1>My Appointments</h1>
    <p>Track and manage all your bookings</p>
</div>

<div class="main">

    <?php if ($flash && $flash['type'] === 'success'): ?>
        <div class="alert alert-success">✅ <?= htmlspecialchars($flash['message']) ?></div>
    <?php endif; ?>

    <!-- Stats -->
    <div class="stats-row">
        <div class="stat-card">
            <div class="stat-num"><?= $statusCounts['all'] ?></div>
            <div class="stat-label">Total</div>
        </div>
        <div class="stat-card">
            <div class="stat-num" style="color:#d97706"><?= $statusCounts['pending'] ?></div>
            <div class="stat-label">Pending</div>
        </div>
        <div class="stat-card">
            <div class="stat-num" style="color:#38a169"><?= $statusCounts['confirmed'] ?></div>
            <div class="stat-label">Confirmed</div>
        </div>
        <div class="stat-card">
            <div class="stat-num" style="color:#718096"><?= $statusCounts['completed'] ?></div>
            <div class="stat-label">Completed</div>
        </div>
        <div class="stat-card">
            <div class="stat-num" style="color:#e53e3e"><?= $statusCounts['cancelled'] ?></div>
            <div class="stat-label">Cancelled</div>
        </div>
    </div>

    <!-- Filter tabs -->
    <div class="filter-tabs">
        <?php foreach (['all'=>'All','pending'=>'Pending','confirmed'=>'Confirmed','completed'=>'Completed','cancelled'=>'Cancelled'] as $key => $label): ?>
            <a href="history.php?filter=<?= $key ?>"
               class="filter-tab <?= $filter === $key ? 'active' : '' ?>">
                <?= $label ?> <span class="badge"><?= $statusCounts[$key] ?></span>
            </a>
        <?php endforeach; ?>
    </div>

    <!-- Appointments -->
    <?php if (empty($appointments)): ?>
        <div class="empty-state">
            <div class="icon">📭</div>
            <h3>No appointments found</h3>
            <p><?= $filter === 'all' ? "You haven't booked any appointments yet." : "No $filter appointments." ?></p>
            <a href="services.php" class="btn-primary">Book Your First Appointment</a>
        </div>
    <?php else: ?>
        <div class="appt-list">
            <?php foreach ($appointments as $i => $appt): ?>
            <div class="appt-card" style="animation-delay: <?= $i * 0.05 ?>s">
                <div class="appt-icon"><?= $appt['icon'] ?></div>
                <div class="appt-info">
                    <div class="appt-name"><?= htmlspecialchars($appt['service_name']) ?></div>
                    <div class="appt-meta">
                        <span>📅 <?= date('D, d M Y', strtotime($appt['appointment_date'])) ?></span>
                        <span>🕐 <?= substr($appt['appointment_time'], 0, 5) ?></span>
                        <span>⏱ <?= $appt['duration_minutes'] ?> min</span>
                        <span>💰 <?= number_format($appt['price'], 0, '.', ' ') ?> FCFA</span>
                    </div>
                    <?php if ($appt['notes']): ?>
                        <div style="margin-top:6px;font-size:0.82rem;color:var(--text-muted);font-style:italic;">
                            📝 <?= htmlspecialchars($appt['notes']) ?>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="appt-right">
                    <span class="badge-status badge-<?= $appt['status'] ?>">
                        <?= ucfirst($appt['status']) ?>
                    </span>
                    <?php if ($appt['status'] === 'pending' && $appt['appointment_date'] >= $today): ?>
                        <form method="POST" onsubmit="return confirm('Cancel this appointment?')">
                            <input type="hidden" name="cancel_id" value="<?= $appt['id'] ?>">
                            <button type="submit" class="btn-cancel">Cancel</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

</div>
</body>
</html>
