<?php
require_once 'config.php';
redirectIfLoggedIn();

$error = '';
$success = '';
$mode = $_GET['mode'] ?? 'login'; // 'login' or 'register'

// Handle Login
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {

    if ($_POST['action'] === 'login') {
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($email) || empty($password)) {
            $error = 'Please fill in all fields.';
        } else {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                $_SESSION['user_id']   = $user['id'];
                $_SESSION['user_name'] = $user['full_name'];
                $_SESSION['user_email']= $user['email'];
                setFlash('success', 'Welcome back, ' . $user['full_name'] . '!');
                header("Location: services.php");
                exit;
            } else {
                $error = 'Invalid email or password.';
            }
        }

    } elseif ($_POST['action'] === 'register') {
        $full_name = trim($_POST['full_name'] ?? '');
        $email     = trim($_POST['email'] ?? '');
        $phone     = trim($_POST['phone'] ?? '');
        $password  = $_POST['password'] ?? '';
        $confirm   = $_POST['confirm_password'] ?? '';

        if (empty($full_name) || empty($email) || empty($password)) {
            $error = 'Please fill in all required fields.';
            $mode  = 'register';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
            $mode  = 'register';
        } elseif (strlen($password) < 6) {
            $error = 'Password must be at least 6 characters.';
            $mode  = 'register';
        } elseif ($password !== $confirm) {
            $error = 'Passwords do not match.';
            $mode  = 'register';
        } else {
            // Check if email exists
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $error = 'An account with this email already exists.';
                $mode  = 'register';
            } else {
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                $stmt   = $pdo->prepare("INSERT INTO users (full_name, email, password, phone) VALUES (?, ?, ?, ?)");
                $stmt->execute([$full_name, $email, $hashed, $phone]);
                $success = 'Account created! You can now log in.';
                $mode    = 'login';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MediBook – <?= $mode === 'login' ? 'Sign In' : 'Create Account' ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;600;700&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --teal:        #0d7377;
            --teal-light:  #14a085;
            --teal-dark:   #0a5c60;
            --cream:       #faf8f4;
            --warm-white:  #ffffff;
            --text:        #1a2332;
            --text-muted:  #6b7a8d;
            --border:      #e2e8f0;
            --error:       #e53e3e;
            --success:     #38a169;
            --shadow:      0 20px 60px rgba(13,115,119,0.12);
        }

        body {
            font-family: 'DM Sans', sans-serif;
            background: var(--cream);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }

        /* Decorative background */
        body::before {
            content: '';
            position: fixed;
            top: -200px; right: -200px;
            width: 600px; height: 600px;
            background: radial-gradient(circle, rgba(13,115,119,0.08) 0%, transparent 70%);
            border-radius: 50%;
            pointer-events: none;
        }
        body::after {
            content: '';
            position: fixed;
            bottom: -150px; left: -150px;
            width: 500px; height: 500px;
            background: radial-gradient(circle, rgba(20,160,133,0.07) 0%, transparent 70%);
            border-radius: 50%;
            pointer-events: none;
        }

        .page-wrapper {
            display: flex;
            width: 900px;
            max-width: 96vw;
            min-height: 580px;
            background: var(--warm-white);
            border-radius: 24px;
            box-shadow: var(--shadow);
            overflow: hidden;
            animation: fadeUp 0.6s ease;
        }

        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(24px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        /* Left panel */
        .panel-left {
            width: 42%;
            background: linear-gradient(145deg, var(--teal-dark) 0%, var(--teal) 50%, var(--teal-light) 100%);
            padding: 52px 40px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
            overflow: hidden;
        }
        .panel-left::before {
            content: '';
            position: absolute;
            top: -80px; right: -80px;
            width: 280px; height: 280px;
            border: 40px solid rgba(255,255,255,0.06);
            border-radius: 50%;
        }
        .panel-left::after {
            content: '';
            position: absolute;
            bottom: -60px; left: -60px;
            width: 220px; height: 220px;
            border: 30px solid rgba(255,255,255,0.05);
            border-radius: 50%;
        }
        .brand {
            position: relative; z-index: 1;
        }
        .brand-icon {
            font-size: 2.4rem;
            margin-bottom: 12px;
            display: block;
        }
        .brand-name {
            font-family: 'Cormorant Garamond', serif;
            font-size: 2.2rem;
            font-weight: 700;
            color: white;
            line-height: 1;
            letter-spacing: -0.5px;
        }
        .brand-tagline {
            font-size: 0.82rem;
            color: rgba(255,255,255,0.65);
            margin-top: 8px;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            font-weight: 300;
        }
        .panel-features {
            position: relative; z-index: 1;
        }
        .feature-item {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 20px;
            color: rgba(255,255,255,0.85);
            font-size: 0.88rem;
        }
        .feature-dot {
            width: 8px; height: 8px;
            border-radius: 50%;
            background: rgba(255,255,255,0.5);
            flex-shrink: 0;
        }
        .panel-footer {
            font-size: 0.75rem;
            color: rgba(255,255,255,0.4);
            position: relative; z-index: 1;
        }

        /* Right panel */
        .panel-right {
            flex: 1;
            padding: 52px 48px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .form-title {
            font-family: 'Cormorant Garamond', serif;
            font-size: 2rem;
            font-weight: 700;
            color: var(--text);
            margin-bottom: 6px;
        }
        .form-subtitle {
            font-size: 0.88rem;
            color: var(--text-muted);
            margin-bottom: 32px;
        }

        /* Tabs */
        .tabs {
            display: flex;
            gap: 0;
            background: var(--cream);
            border-radius: 10px;
            padding: 4px;
            margin-bottom: 28px;
        }
        .tab-btn {
            flex: 1;
            padding: 10px;
            border: none;
            background: transparent;
            border-radius: 8px;
            font-family: 'DM Sans', sans-serif;
            font-size: 0.88rem;
            font-weight: 500;
            color: var(--text-muted);
            cursor: pointer;
            transition: all 0.25s ease;
            text-decoration: none;
            text-align: center;
            display: block;
        }
        .tab-btn.active {
            background: var(--warm-white);
            color: var(--teal);
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }

        /* Alert messages */
        .alert {
            padding: 12px 16px;
            border-radius: 10px;
            font-size: 0.86rem;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .alert-error   { background: #fff5f5; color: var(--error);   border-left: 3px solid var(--error);   }
        .alert-success { background: #f0fff4; color: var(--success); border-left: 3px solid var(--success); }

        /* Form fields */
        .form-row {
            display: flex;
            gap: 14px;
        }
        .form-group {
            margin-bottom: 18px;
            flex: 1;
        }
        .form-group label {
            display: block;
            font-size: 0.8rem;
            font-weight: 500;
            color: var(--text);
            margin-bottom: 6px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .form-group input {
            width: 100%;
            padding: 12px 16px;
            border: 1.5px solid var(--border);
            border-radius: 10px;
            font-family: 'DM Sans', sans-serif;
            font-size: 0.92rem;
            color: var(--text);
            background: var(--cream);
            transition: border-color 0.2s, box-shadow 0.2s;
            outline: none;
        }
        .form-group input:focus {
            border-color: var(--teal);
            background: white;
            box-shadow: 0 0 0 3px rgba(13,115,119,0.08);
        }
        .form-group input::placeholder { color: #b0bec5; }

        /* Submit button */
        .btn-submit {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, var(--teal) 0%, var(--teal-light) 100%);
            color: white;
            border: none;
            border-radius: 12px;
            font-family: 'DM Sans', sans-serif;
            font-size: 0.95rem;
            font-weight: 500;
            cursor: pointer;
            transition: transform 0.2s, box-shadow 0.2s;
            letter-spacing: 0.3px;
            margin-top: 4px;
        }
        .btn-submit:hover {
            transform: translateY(-1px);
            box-shadow: 0 8px 24px rgba(13,115,119,0.3);
        }
        .btn-submit:active { transform: translateY(0); }

        .switch-text {
            text-align: center;
            margin-top: 20px;
            font-size: 0.85rem;
            color: var(--text-muted);
        }
        .switch-text a {
            color: var(--teal);
            text-decoration: none;
            font-weight: 500;
        }
        .switch-text a:hover { text-decoration: underline; }

        @media (max-width: 700px) {
            .panel-left { display: none; }
            .panel-right { padding: 36px 28px; }
        }
    </style>
</head>
<body>

<div class="page-wrapper">

    <!-- Left decorative panel -->
    <div class="panel-left">
        <div class="brand">
            <span class="brand-icon">🏥</span>
            <div class="brand-name">MediBook</div>
            <div class="brand-tagline">Appointment Booking System</div>
        </div>
        <div class="panel-features">
            <div class="feature-item"><span class="feature-dot"></span> Book appointments in seconds</div>
            <div class="feature-item"><span class="feature-dot"></span> Choose from multiple services</div>
            <div class="feature-item"><span class="feature-dot"></span> View your full history</div>
            <div class="feature-item"><span class="feature-dot"></span> Manage your profile</div>
        </div>
        <div class="panel-footer">© 2025 MediBook. All rights reserved.</div>
    </div>

    <!-- Right form panel -->
    <div class="panel-right">

        <div class="form-title"><?= $mode === 'login' ? 'Welcome back' : 'Create account' ?></div>
        <div class="form-subtitle"><?= $mode === 'login' ? 'Sign in to manage your appointments' : 'Join us to start booking appointments' ?></div>

        <!-- Tabs -->
        <div class="tabs">
            <a href="login.php?mode=login" class="tab-btn <?= $mode === 'login' ? 'active' : '' ?>">Sign In</a>
            <a href="login.php?mode=register" class="tab-btn <?= $mode === 'register' ? 'active' : '' ?>">Register</a>
        </div>

        <!-- Flash / inline messages -->
        <?php if ($error): ?>
            <div class="alert alert-error">⚠️ <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success">✅ <?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <!-- LOGIN FORM -->
        <?php if ($mode === 'login'): ?>
        <form method="POST">
            <input type="hidden" name="action" value="login">
            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="email" placeholder="you@example.com" required autofocus>
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" placeholder="Enter your password" required>
            </div>
            <button type="submit" class="btn-submit">Sign In →</button>
        </form>
        <div class="switch-text">Don't have an account? <a href="login.php?mode=register">Register here</a></div>

        <!-- REGISTER FORM -->
        <?php else: ?>
        <form method="POST">
            <input type="hidden" name="action" value="register">
            <div class="form-row">
                <div class="form-group">
                    <label>Full Name *</label>
                    <input type="text" name="full_name" placeholder="Your full name" required>
                </div>
                <div class="form-group">
                    <label>Phone</label>
                    <input type="tel" name="phone" placeholder="+237 6XX XXX XXX">
                </div>
            </div>
            <div class="form-group">
                <label>Email Address *</label>
                <input type="email" name="email" placeholder="you@example.com" required>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Password *</label>
                    <input type="password" name="password" placeholder="Min. 6 characters" required>
                </div>
                <div class="form-group">
                    <label>Confirm Password *</label>
                    <input type="password" name="confirm_password" placeholder="Repeat password" required>
                </div>
            </div>
            <button type="submit" class="btn-submit">Create Account →</button>
        </form>
        <div class="switch-text">Already have an account? <a href="login.php?mode=login">Sign in</a></div>
        <?php endif; ?>

    </div>
</div>

</body>
</html>
