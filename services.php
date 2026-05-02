<?php
require_once 'config.php';
requireLogin();

// Fetch all services
$stmt = $pdo->query("SELECT * FROM services ORDER BY name ASC");
$services = $stmt->fetchAll();

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MediBook – Services</title>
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
            --success:    #38a169;
            --card-shadow: 0 4px 20px rgba(0,0,0,0.07);
        }

        body {
            font-family: 'DM Sans', sans-serif;
            background: var(--cream);
            color: var(--text);
            min-height: 100vh;
        }

        /* ── Navbar ── */
        nav {
            background: var(--white);
            border-bottom: 1px solid var(--border);
            padding: 0 40px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            height: 64px;
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: 0 2px 12px rgba(0,0,0,0.05);
        }
        .nav-brand {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.6rem;
            font-weight: 700;
            color: var(--teal);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .nav-links {
            display: flex;
            align-items: center;
            gap: 4px;
        }
        .nav-links a {
            padding: 8px 16px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 0.88rem;
            font-weight: 500;
            color: var(--text-muted);
            transition: all 0.2s;
        }
        .nav-links a:hover      { background: var(--cream); color: var(--text); }
        .nav-links a.active     { background: rgba(13,115,119,0.1); color: var(--teal); }
        .nav-links a.nav-logout {
            color: #e53e3e;
            margin-left: 8px;
        }
        .nav-links a.nav-logout:hover { background: #fff5f5; }
        .nav-user {
            font-size: 0.82rem;
            color: var(--text-muted);
            margin-right: 8px;
        }

        /* ── Page header ── */
        .page-header {
            background: linear-gradient(135deg, var(--teal-dark), var(--teal-light));
            color: white;
            padding: 48px 40px 52px;
            position: relative;
            overflow: hidden;
        }
        .page-header::after {
            content: '🏥';
            position: absolute;
            right: 60px; top: 50%;
            transform: translateY(-50%);
            font-size: 6rem;
            opacity: 0.12;
        }
        .page-header h1 {
            font-family: 'Cormorant Garamond', serif;
            font-size: 2.4rem;
            font-weight: 700;
            margin-bottom: 8px;
        }
        .page-header p {
            font-size: 0.95rem;
            opacity: 0.8;
        }

        /* ── Main content ── */
        .main {
            max-width: 1100px;
            margin: 0 auto;
            padding: 40px 24px;
        }

        /* ── Flash message ── */
        .alert {
            padding: 14px 18px;
            border-radius: 10px;
            font-size: 0.88rem;
            margin-bottom: 28px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .alert-success { background: #f0fff4; color: var(--success); border-left: 3px solid var(--success); }

        /* ── Section label ── */
        .section-label {
            font-size: 0.75rem;
            font-weight: 500;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 1.5px;
            margin-bottom: 20px;
        }

        /* ── Services grid ── */
        .services-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
        }

        .service-card {
            background: var(--white);
            border-radius: 16px;
            padding: 28px;
            box-shadow: var(--card-shadow);
            border: 1.5px solid var(--border);
            transition: transform 0.25s, box-shadow 0.25s, border-color 0.25s;
            display: flex;
            flex-direction: column;
            gap: 14px;
            animation: fadeUp 0.5s ease both;
        }
        .service-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 36px rgba(13,115,119,0.12);
            border-color: var(--teal-light);
        }

        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(16px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        .service-card:nth-child(1) { animation-delay: 0.05s; }
        .service-card:nth-child(2) { animation-delay: 0.10s; }
        .service-card:nth-child(3) { animation-delay: 0.15s; }
        .service-card:nth-child(4) { animation-delay: 0.20s; }
        .service-card:nth-child(5) { animation-delay: 0.25s; }
        .service-card:nth-child(6) { animation-delay: 0.30s; }

        .service-top {
            display: flex;
            align-items: center;
            gap: 14px;
        }
        .service-icon {
            width: 52px; height: 52px;
            background: linear-gradient(135deg, rgba(13,115,119,0.1), rgba(20,160,133,0.1));
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.6rem;
            flex-shrink: 0;
        }
        .service-name {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--text);
            line-height: 1.2;
        }
        .service-desc {
            font-size: 0.86rem;
            color: var(--text-muted);
            line-height: 1.6;
        }
        .service-meta {
            display: flex;
            gap: 16px;
            padding-top: 4px;
            border-top: 1px solid var(--border);
        }
        .meta-item {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 0.82rem;
            color: var(--text-muted);
        }
        .meta-item span { font-size: 0.95rem; }

        .service-price {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--teal);
        }

        .btn-book {
            display: block;
            text-align: center;
            padding: 11px;
            background: linear-gradient(135deg, var(--teal), var(--teal-light));
            color: white;
            border-radius: 10px;
            text-decoration: none;
            font-size: 0.88rem;
            font-weight: 500;
            transition: opacity 0.2s, transform 0.2s;
            margin-top: auto;
        }
        .btn-book:hover {
            opacity: 0.9;
            transform: translateY(-1px);
        }

        /* ── Empty state ── */
        .empty-state {
            text-align: center;
            padding: 80px 20px;
            color: var(--text-muted);
        }
        .empty-state .icon { font-size: 3rem; margin-bottom: 16px; }
        .empty-state p { font-size: 1rem; }

        @media (max-width: 600px) {
            nav { padding: 0 16px; }
            .page-header { padding: 32px 20px 36px; }
            .main { padding: 24px 16px; }
            .nav-user { display: none; }
        }
    </style>
</head>
<body>

<!-- Navbar -->
<nav>
    <a href="services.php" class="nav-brand">🏥 MediBook</a>
    <div class="nav-links">
        <span class="nav-user">👤 <?= htmlspecialchars($_SESSION['user_name']) ?></span>
        <a href="services.php" class="active">Services</a>
        <a href="calendar.php">Calendar</a>
        <a href="history.php">History</a>
        <a href="profile.php">Profile</a>
        <a href="logout.php" class="nav-logout">Logout</a>
    </div>
</nav>

<!-- Page header -->
<div class="page-header">
    <h1>Our Services</h1>
    <p>Choose a service below to book your appointment</p>
</div>

<!-- Main content -->
<div class="main">

    <?php if ($flash && $flash['type'] === 'success'): ?>
        <div class="alert alert-success">✅ <?= htmlspecialchars($flash['message']) ?></div>
    <?php endif; ?>

    <div class="section-label"><?= count($services) ?> services available</div>

    <?php if (empty($services)): ?>
        <div class="empty-state">
            <div class="icon">🩺</div>
            <p>No services available at the moment.</p>
        </div>
    <?php else: ?>
        <div class="services-grid">
            <?php foreach ($services as $service): ?>
            <div class="service-card">
                <div class="service-top">
                    <div class="service-icon"><?= $service['icon'] ?></div>
                    <div class="service-name"><?= htmlspecialchars($service['name']) ?></div>
                </div>
                <div class="service-desc"><?= htmlspecialchars($service['description']) ?></div>
                <div class="service-meta">
                    <div class="meta-item"><span>⏱</span> <?= $service['duration_minutes'] ?> min</div>
                    <div class="meta-item service-price">
                        <?= number_format($service['price'], 0, '.', ' ') ?> FCFA
                    </div>
                </div>
                <a href="book.php?service_id=<?= $service['id'] ?>" class="btn-book">Book Appointment →</a>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

</div>

</body>
</html>
