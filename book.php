<?php
require_once 'config.php';
requireLogin();

// Pre-fill service or date from URL
$preServiceId = isset($_GET['service_id']) ? (int) $_GET['service_id'] : 0;
$preDate = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');

// Validate pre-filled date (not in past)
if ($preDate < date('Y-m-d'))
    $preDate = date('Y-m-d');

// Fetch all services for dropdown
$services = $pdo->query("SELECT * FROM services ORDER BY name ASC")->fetchAll();

// Available time slots
$timeSlots = [
    '08:00',
    '08:30',
    '09:00',
    '09:30',
    '10:00',
    '10:30',
    '11:00',
    '11:30',
    '13:00',
    '13:30',
    '14:00',
    '14:30',
    '15:00',
    '15:30',
    '16:00',
    '16:30',
    '17:00'
];

$error = '';
$success = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $serviceId = (int) ($_POST['service_id'] ?? 0);
    $date = trim($_POST['appointment_date'] ?? '');
    $time = trim($_POST['appointment_time'] ?? '');
    $notes = trim($_POST['notes'] ?? '');

    if (!$serviceId || empty($date) || empty($time)) {
        $error = 'Please fill in all required fields.';
    } elseif ($date < date('Y-m-d')) {
        $error = 'You cannot book an appointment in the past.';
    } else {
        // Check if slot already taken for this user
        $check = $pdo->prepare("
            SELECT id FROM appointments
            WHERE user_id = ? AND appointment_date = ? AND appointment_time = ?
            AND status != 'cancelled'
        ");
        $check->execute([$_SESSION['user_id'], $date, $time]);
        if ($check->fetch()) {
            $error = 'You already have an appointment at this time. Please choose another slot.';
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO appointments (user_id, service_id, appointment_date, appointment_time, notes)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([$_SESSION['user_id'], $serviceId, $date, $time, $notes]);
            setFlash('success', 'Your appointment has been booked successfully!');
            header("Location: history.php");
            exit;
        }
    }
}

// Get selected service info
$selectedService = null;
if ($preServiceId) {
    $s = $pdo->prepare("SELECT * FROM services WHERE id = ?");
    $s->execute([$preServiceId]);
    $selectedService = $s->fetch();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MediBook – Book Appointment</title>
    <link
        href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;600;700&family=DM+Sans:wght@300;400;500&display=swap"
        rel="stylesheet">
    <style>
        *,
        *::before,
        *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        :root {
            --teal: #0d7377;
            --teal-light: #14a085;
            --teal-dark: #0a5c60;
            --cream: #faf8f4;
            --white: #ffffff;
            --text: #1a2332;
            --text-muted: #6b7a8d;
            --border: #e2e8f0;
            --error: #e53e3e;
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
            display: flex;
            align-items: center;
            justify-content: space-between;
            height: 64px;
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.05);
        }

        .nav-brand {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.6rem;
            font-weight: 700;
            color: var(--teal);
            text-decoration: none;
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

        .nav-links a:hover {
            background: var(--cream);
            color: var(--text);
        }

        .nav-links a.active {
            background: rgba(13, 115, 119, 0.1);
            color: var(--teal);
        }

        .nav-links a.nav-logout {
            color: #e53e3e;
            margin-left: 8px;
        }

        .nav-links a.nav-logout:hover {
            background: #fff5f5;
        }

        .nav-user {
            font-size: 0.82rem;
            color: var(--text-muted);
            margin-right: 8px;
        }

        /* Page header */
        .page-header {
            background: linear-gradient(135deg, var(--teal-dark), var(--teal-light));
            color: white;
            padding: 48px 40px 52px;
            position: relative;
            overflow: hidden;
        }

        .page-header::after {
            content: '📋';
            position: absolute;
            right: 60px;
            top: 50%;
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

        /* Main */
        .main {
            max-width: 700px;
            margin: 0 auto;
            padding: 40px 24px;
        }

        /* Alert */
        .alert {
            padding: 14px 18px;
            border-radius: 10px;
            font-size: 0.88rem;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert-error {
            background: #fff5f5;
            color: var(--error);
            border-left: 3px solid var(--error);
        }

        /* Form card */
        .form-card {
            background: var(--white);
            border-radius: 20px;
            box-shadow: 0 4px 24px rgba(0, 0, 0, 0.07);
            overflow: hidden;
            animation: fadeUp 0.5s ease;
        }

        @keyframes fadeUp {
            from {
                opacity: 0;
                transform: translateY(16px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .form-card-header {
            padding: 28px 32px;
            border-bottom: 1px solid var(--border);
            background: rgba(13, 115, 119, 0.03);
        }

        .form-card-header h2 {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--text);
        }

        .form-card-header p {
            font-size: 0.85rem;
            color: var(--text-muted);
            margin-top: 4px;
        }

        .form-body {
            padding: 32px;
        }

        /* Service preview */
        .service-preview {
            background: linear-gradient(135deg, rgba(13, 115, 119, 0.06), rgba(20, 160, 133, 0.06));
            border: 1.5px solid rgba(13, 115, 119, 0.15);
            border-radius: 12px;
            padding: 16px 20px;
            display: flex;
            align-items: center;
            gap: 14px;
            margin-bottom: 28px;
        }

        .service-preview .icon {
            font-size: 2rem;
        }

        .service-preview .name {
            font-weight: 600;
            color: var(--text);
            font-size: 1rem;
        }

        .service-preview .meta {
            font-size: 0.82rem;
            color: var(--text-muted);
            margin-top: 2px;
        }

        /* Form fields */
        .form-group {
            margin-bottom: 22px;
        }

        .form-group label {
            display: block;
            font-size: 0.8rem;
            font-weight: 500;
            color: var(--text);
            margin-bottom: 8px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .form-group select,
        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 13px 16px;
            border: 1.5px solid var(--border);
            border-radius: 10px;
            font-family: 'DM Sans', sans-serif;
            font-size: 0.92rem;
            color: var(--text);
            background: var(--cream);
            transition: border-color 0.2s, box-shadow 0.2s;
            outline: none;
        }

        .form-group select:focus,
        .form-group input:focus,
        .form-group textarea:focus {
            border-color: var(--teal);
            background: white;
            box-shadow: 0 0 0 3px rgba(13, 115, 119, 0.08);
        }

        .form-group textarea {
            resize: vertical;
            min-height: 90px;
        }

        /* Time slots grid */
        .time-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 10px;
            margin-top: 4px;
        }

        .time-slot {
            padding: 10px;
            border: 1.5px solid var(--border);
            border-radius: 8px;
            text-align: center;
            font-size: 0.88rem;
            font-weight: 500;
            color: var(--text-muted);
            cursor: pointer;
            transition: all 0.2s;
            background: var(--cream);
        }

        .time-slot:hover {
            border-color: var(--teal);
            color: var(--teal);
            background: white;
        }

        .time-slot.selected {
            background: var(--teal);
            color: white;
            border-color: var(--teal);
        }

        input[name="appointment_time"] {
            display: none;
        }

        /* Divider */
        .divider {
            border: none;
            border-top: 1px solid var(--border);
            margin: 28px 0;
        }

        /* Submit */
        .btn-submit {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, var(--teal), var(--teal-light));
            color: white;
            border: none;
            border-radius: 12px;
            font-family: 'DM Sans', sans-serif;
            font-size: 0.95rem;
            font-weight: 500;
            cursor: pointer;
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .btn-submit:hover {
            transform: translateY(-1px);
            box-shadow: 0 8px 24px rgba(13, 115, 119, 0.3);
        }

        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            color: var(--text-muted);
            text-decoration: none;
            font-size: 0.88rem;
            margin-bottom: 20px;
            transition: color 0.2s;
        }

        .back-link:hover {
            color: var(--teal);
        }

        @media (max-width: 600px) {
            nav {
                padding: 0 16px;
            }

            .page-header {
                padding: 32px 20px 36px;
            }

            .main {
                padding: 20px 12px;
            }

            .form-body {
                padding: 20px;
            }

            .time-grid {
                grid-template-columns: repeat(3, 1fr);
            }

            .nav-user {
                display: none;
            }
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
            <a href="history.php">History</a>
            <a href="profile.php">Profile</a>
            <a href="logout.php" class="nav-logout">Logout</a>
        </div>
    </nav>

    <div class="page-header">
        <h1>Book Appointment</h1>
        <p>Select a service, date and time that works for you</p>
    </div>

    <div class="main">
        <a href="services.php" class="back-link">← Back to Services</a>

        <?php if ($error): ?>
            <div class="alert alert-error">⚠️ <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <div class="form-card">
            <div class="form-card-header">
                <h2>Appointment Details</h2>
                <p>All fields marked * are required</p>
            </div>
            <div class="form-body">
                <form method="POST">

                    <!-- Service preview if coming from services page -->
                    <?php if ($selectedService): ?>
                        <div class="service-preview">
                            <div class="icon"><?= $selectedService['icon'] ?></div>
                            <div>
                                <div class="name"><?= htmlspecialchars($selectedService['name']) ?></div>
                                <div class="meta">
                                    ⏱ <?= $selectedService['duration_minutes'] ?> min &nbsp;|&nbsp;
                                    <?= number_format($selectedService['price'], 0, '.', ' ') ?> FCFA
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Service -->
                    <div class="form-group">
                        <label>Service *</label>
                        <select name="service_id" required>
                            <option value="">— Select a service —</option>
                            <?php foreach ($services as $svc): ?>
                                <option value="<?= $svc['id'] ?>" <?= ($svc['id'] == $preServiceId) ? 'selected' : '' ?>>
                                    <?= $svc['icon'] ?>     <?= htmlspecialchars($svc['name']) ?>
                                    (<?= number_format($svc['price'], 0, '.', ' ') ?> FCFA)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Date -->
                    <div class="form-group">
                        <label>Appointment Date *</label>
                        <input type="date" name="appointment_date" value="<?= htmlspecialchars($preDate) ?>"
                            min="<?= date('Y-m-d') ?>" required>
                    </div>

                    <hr class="divider">

                    <!-- Time slots -->
                    <div class="form-group">
                        <label>Preferred Time *</label>
                        <input type="hidden" name="appointment_time" id="timeInput" required>
                        <div class="time-grid">
                            <?php foreach ($timeSlots as $slot): ?>
                                <div class="time-slot" onclick="selectTime('<?= $slot ?>', this)">
                                    <?= $slot ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Notes -->
                    <div class="form-group">
                        <label>Notes (optional)</label>
                        <textarea name="notes" placeholder="Any additional information for the doctor..."></textarea>
                    </div>

                    <button type="submit" class="btn-submit">Confirm Booking →</button>
                </form>
            </div>
        </div>
    </div>

    <script>
        function selectTime(time, el) {
            document.querySelectorAll('.time-slot').forEach(s => s.classList.remove('selected'));
            el.classList.add('selected');
            document.getElementById('timeInput').value = time;
        }
    </script>

</body>

</html>