<?php
function e($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function logged_in() { return !empty($_SESSION['user_id']); }
function admin_logged_in() { return !empty($_SESSION['admin_id']); }
function require_login() {
    if (!logged_in()) { header('Location: login.php'); exit; }
}
function app_access() { return (logged_in() && ($_SESSION['role'] ?? '') !== 'admin') || !empty($_SESSION['guest_mode']); }
function require_app_access() {
    if (!app_access()) { header('Location: landing.php'); exit; }
}
function app_name() { return $_SESSION['full_name'] ?? 'Guest player'; }
function booking_price_for_period($startTime, $durationHours) {
    $startHour = (int)substr($startTime, 0, 2);
    $price = 0.0;
    for ($hour = $startHour; $hour < $startHour + $durationHours; $hour++) {
        $price += $hour >= 16 ? 25.00 : 18.00;
    }
    return $price;
}
function reservation_owner_sql() {
    return logged_in() ? 'r.user_id=?' : 'r.user_id IS NULL AND r.guest_email=?';
}
function reservation_owner_value() {
    return logged_in() ? $_SESSION['user_id'] : ($_SESSION['guest_email'] ?? '');
}
function require_admin() {
    if (!admin_logged_in()) { header('Location: admin_login.php'); exit; }
    $pdo = $GLOBALS['pdo'];
    $stmt = $pdo->prepare("SELECT user_id,full_name,email FROM users WHERE user_id=? AND role='admin' AND email LIKE '%@admin.com'");
    $stmt->execute([$_SESSION['admin_id']]);
    $admin = $stmt->fetch();
    if (!$admin) {
        unset($_SESSION['admin_id'], $_SESSION['admin_name'], $_SESSION['admin_email']);
        http_response_code(403);
        exit('Administrator access is no longer authorized.');
    }
    $_SESSION['admin_name'] = $admin['full_name'];
    $_SESSION['admin_email'] = $admin['email'];
}
function csrf_token() {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function verify_csrf() {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' &&
        !hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(419); exit('Invalid form token. Please go back and try again.');
    }
}
function flash($message, $type='success') { $_SESSION['flash'] = [$message, $type]; }
function take_flash() { $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f; }
