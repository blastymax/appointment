<?php
// config.php - Database connection (include this in every page)

define('DB_HOST', 'localhost');
define('DB_NAME', 'appointment_booking');
define('DB_USER', 'root');
define('DB_PASS', '');

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    die("<div style='font-family:sans-serif;padding:20px;color:red;'>
        <h3>Database Connection Failed</h3>
        <p>" . htmlspecialchars($e->getMessage()) . "</p>
        <p>Make sure XAMPP is running and you have imported <strong>database.sql</strong></p>
    </div>");
}

session_start();

// Helper: redirect if not logged in
function requireLogin() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php");
        exit;
    }
}

// Helper: redirect if already logged in
function redirectIfLoggedIn() {
    if (isset($_SESSION['user_id'])) {
        header("Location: services.php");
        exit;
    }
}

// Helper: show flash message
function setFlash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}
?>
