<?php
require_once 'config.php';
requireLogin();

$error   = '';
$success = '';

// Fetch current user
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Update profile info
    if (isset($_POST['action']) && $_POST['action'] === 'update_profile') {
        $full_name = trim($_POST['full_name'] ?? '');
        $phone     = trim($_POST['phone'] ?? '');
        $email     = trim($_POST['email'] ?? '');

        if (empty($full_name) || empty($email)) {
            $error = 'Name and email are required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } else {
            // Check email not taken by another user
            $check = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $check->execute([$email, $_SESSION['user_id']]);
            if ($check->fetch()) {
                $error = 'This email is already used by another account.';
            } else {
                $pdo->prepare("UPDATE users SET full_name=?, email=?, phone=? WHERE id=?")
                    ->execute([$full_name, $email, $phone, $_SESSION['user_id']]);
                $_SESSION['user_name']  = $full_name;
                $_SESSION['user_email'] = $email;
                $success = 'Profile updated successfully!';
                // Refresh user data
                $stmt->execute([$_SESSION['user_id']]);
                $user = $stmt->fetch();
            }
        }
    }

    // Change password
    if (isset($_POST['action']) && $_POST['action'] === 'change_password') {
        $current  = $_POST['current_password'] ?? '';
        $new      = $_POST['new_password'] ?? '';
        $confirm  = $_POST['confirm_password'] ?? '';

        if (empty($current) || empty($new) || empty($confirm)) {
            $error = 'Please fill in all password fields.';
        } elseif (!password_verify($current, $user['password'])) {
            $error = 'Current password is incorrect.';
        } elseif (strlen($new) < 6) {
            $error = 'New password must be at least 6 characters.';
        } elseif ($new !== $confirm) {
            $error = 'New passwords do not match.';
        } else {
            $hashed = password_hash($new, PASSWORD_DEFAULT);
            $pdo->prepare("UPDATE users SET password=? WHERE id=?")->execute([$hashed, $_SESSION['user_id']]);
            $success = 'Password changed successfully!';
        }
    }
}

// Appointment summary
$summary = $pdo->prepare("
    SELECT
        COUNT(*) as total,
        SUM(CASE WHEN status='pending'   THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status='completed' THEN 1 ELSE 0 END) as completed,
        SUM(CASE WHEN status='cancelled' THEN 1 ELSE 0 END) as cancelled
    FROM appointments WHERE user_id = ?
");
$summary->execute([$_SESSION['user_id']]);
$stats = $summary->fetch();

// Member since
$memberSince = date('F Y', strtotime($user['created_at']));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MediBook – Profile</title>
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
            --error:      #e53e3e;
            --success:    #38a169;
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
        .page-header::after { content: '👤'; position: absolute; right: 60px; top: 50%; transform: translateY(-50%); font-size: 6rem; opacity: 0.12; }
        .page-header h1 { font-family: 'Cormorant Garamond', serif; font-size: 2.4rem; font-weight: 700; margin-bottom: 8px; }
        .page-header p { font-size: 0.95rem; opacity: 0.8; }

        .main { max-width: 900px; margin: 0 auto; padding: 40px 24px; display: grid; grid-template-columns: 280px 1fr; gap: 24px; }

        /* Alert */
        .alert { padding: 13px 18px; border-radius: 10px; font-size: 0.88rem; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; }
        .alert-error   { background: #fff5f5; color: var(--error);   border-left: 3px solid var(--error);   }
        .alert-success { background: #f0fff4; color: var(--success); border-left: 3px solid var(--success); }

        /* Left sidebar */
        .sidebar { display: flex; flex-direction: column; gap: 16px; }

        .profile-card {
            background: var(--white); border-radius: 20px;
            padding: 28px 24px; text-align: center;
            box-shadow: 0 4px 20px rgba(0,0,0,0.06);
            border: 1.5px solid var(--border);
        }
        .avatar {
            width: 80px; height: 80px; border-radius: 50%;
            background: linear-gradient(135deg, var(--teal), var(--teal-light));
            display: flex; align-items: center; justify-content: center;
            font-size: 2rem; color: white; margin: 0 auto 16px;
            font-family: 'Cormorant Garamond', serif; font-weight: 700;
        }
        .profile-name { font-family: 'Cormorant Garamond', serif; font-size: 1.3rem; font-weight: 700; color: var(--text); }
        .profile-email { font-size: 0.82rem; color: var(--text-muted); margin-top: 4px; word-break: break-all; }
        .profile-phone { font-size: 0.82rem; color: var(--text-muted); margin-top: 2px; }
        .member-since { font-size: 0.75rem; color: var(--text-muted); margin-top: 12px; padding-top: 12px; border-top: 1px solid var(--border); }

        .stats-card {
            background: var(--white); border-radius: 16px;
            padding: 20px; box-shadow: 0 4px 20px rgba(0,0,0,0.06);
            border: 1.5px solid var(--border);
        }
        .stats-title { font-size: 0.75rem; font-weight: 500; color: var(--text-muted); text-transform: uppercase; letter-spacing: 1px; margin-bottom: 14px; }
        .stat-row { display: flex; justify-content: space-between; align-items: center; padding: 8px 0; border-bottom: 1px solid var(--border); }
        .stat-row:last-child { border-bottom: none; }
        .stat-row-label { font-size: 0.85rem; color: var(--text-muted); }
        .stat-row-val { font-weight: 600; font-size: 0.95rem; color: var(--text); }

        /* Right content */
        .content { display: flex; flex-direction: column; gap: 20px; }

        .form-card {
            background: var(--white); border-radius: 20px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.06);
            border: 1.5px solid var(--border); overflow: hidden;
            animation: fadeUp 0.5s ease;
        }
        @keyframes fadeUp { from { opacity:0; transform:translateY(12px); } to { opacity:1; transform:translateY(0); } }

        .form-card-header {
            padding: 22px 28px; border-bottom: 1px solid var(--border);
            background: rgba(13,115,119,0.03);
            display: flex; align-items: center; gap: 10px;
        }
        .form-card-header h2 { font-family: 'Cormorant Garamond', serif; font-size: 1.35rem; font-weight: 700; color: var(--text); }
        .form-card-header .hicon { font-size: 1.2rem; }

        .form-body { padding: 24px 28px; }

        .form-row { display: flex; gap: 16px; }
        .form-group { margin-bottom: 18px; flex: 1; }
        .form-group label { display: block; font-size: 0.78rem; font-weight: 500; color: var(--text); margin-bottom: 7px; text-transform: uppercase; letter-spacing: 0.5px; }
        .form-group input {
            width: 100%; padding: 12px 16px;
            border: 1.5px solid var(--border); border-radius: 10px;
            font-family: 'DM Sans', sans-serif; font-size: 0.92rem; color: var(--text);
            background: var(--cream); transition: border-color 0.2s, box-shadow 0.2s; outline: none;
        }
        .form-group input:focus { border-color: var(--teal); background: white; box-shadow: 0 0 0 3px rgba(13,115,119,0.08); }

        .btn-submit {
            padding: 12px 28px;
            background: linear-gradient(135deg, var(--teal), var(--teal-light));
            color: white; border: none; border-radius: 10px;
            font-family: 'DM Sans', sans-serif; font-size: 0.9rem; font-weight: 500;
            cursor: pointer; transition: transform 0.2s, box-shadow 0.2s;
        }
        .btn-submit:hover { transform: translateY(-1px); box-shadow: 0 8px 20px rgba(13,115,119,0.3); }

        @media (max-width: 720px) {
            .main { grid-template-columns: 1fr; }
            nav { padding: 0 16px; }
            .page-header { padding: 32px 20px 36px; }
            .main { padding: 20px 12px; }
            .form-row { flex-direction: column; gap: 0; }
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
        <a href="history.php">History</a>
        <a href="profile.php" class="active">Profile</a>
        <a href="logout.php" class="nav-logout">Logout</a>
    </div>
</nav>

<div class="page-header">
    <h1>My Profile</h1>
    <p>Manage your account information and settings</p>
</div>

<div class="main">

    <!-- Left sidebar -->
    <div class="sidebar">
        <div class="profile-card">
            <div class="avatar"><?= strtoupper(substr($user['full_name'], 0, 1)) ?></div>
            <div class="profile-name"><?= htmlspecialchars($user['full_name']) ?></div>
            <div class="profile-email">✉️ <?= htmlspecialchars($user['email']) ?></div>
            <?php if ($user['phone']): ?>
                <div class="profile-phone">📞 <?= htmlspecialchars($user['phone']) ?></div>
            <?php endif; ?>
            <div class="member-since">Member since <?= $memberSince ?></div>
        </div>

        <div class="stats-card">
            <div class="stats-title">Appointment Summary</div>
            <div class="stat-row">
                <span class="stat-row-label">Total Booked</span>
                <span class="stat-row-val"><?= $stats['total'] ?></span>
            </div>
            <div class="stat-row">
                <span class="stat-row-label">Pending</span>
                <span class="stat-row-val" style="color:#d97706"><?= $stats['pending'] ?></span>
            </div>
            <div class="stat-row">
                <span class="stat-row-label">Completed</span>
                <span class="stat-row-val" style="color:#38a169"><?= $stats['completed'] ?></span>
            </div>
            <div class="stat-row">
                <span class="stat-row-label">Cancelled</span>
                <span class="stat-row-val" style="color:#e53e3e"><?= $stats['cancelled'] ?></span>
            </div>
        </div>
    </div>

    <!-- Right content -->
    <div class="content">

        <?php if ($error): ?>
            <div class="alert alert-error">⚠️ <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success">✅ <?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <!-- Update profile -->
        <div class="form-card">
            <div class="form-card-header">
                <span class="hicon">✏️</span>
                <h2>Personal Information</h2>
            </div>
            <div class="form-body">
                <form method="POST">
                    <input type="hidden" name="action" value="update_profile">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Full Name *</label>
                            <input type="text" name="full_name" value="<?= htmlspecialchars($user['full_name']) ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Phone Number</label>
                            <input type="tel" name="phone" value="<?= htmlspecialchars($user['phone'] ?? '') ?>" placeholder="+237 6XX XXX XXX">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Email Address *</label>
                        <input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required>
                    </div>
                    <button type="submit" class="btn-submit">Save Changes</button>
                </form>
            </div>
        </div>

        <!-- Change password -->
        <div class="form-card">
            <div class="form-card-header">
                <span class="hicon">🔒</span>
                <h2>Change Password</h2>
            </div>
            <div class="form-body">
                <form method="POST">
                    <input type="hidden" name="action" value="change_password">
                    <div class="form-group">
                        <label>Current Password *</label>
                        <input type="password" name="current_password" placeholder="Enter current password" required>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>New Password *</label>
                            <input type="password" name="new_password" placeholder="Min. 6 characters" required>
                        </div>
                        <div class="form-group">
                            <label>Confirm New Password *</label>
                            <input type="password" name="confirm_password" placeholder="Repeat new password" required>
                        </div>
                    </div>
                    <button type="submit" class="btn-submit">Change Password</button>
                </form>
            </div>
        </div>

    </div>
</div>

</body>
</html>
