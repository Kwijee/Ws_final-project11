<?php
$pageTitle = $pageTitle ?? 'PaddlePlay';
$isAuth = in_array(basename($_SERVER['PHP_SELF']), ['login.php','register.php','admin_login.php']);
$isApp = !empty($dashboardBackground) || (!$isAuth && in_array(basename($_SERVER['PHP_SELF']), ['index.php','dashboard.php','book.php','reservations.php','edit_reservation.php','admin.php','admin_bookings.php','admin_courts.php','admin_payments.php','admin_users.php','open_play.php','tournaments.php','profile.php']));
?>
<!doctype html><html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($pageTitle) ?> | PaddlePlay</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . '/../assets/css/style.css') ?>"></head><body class="<?= $isAuth ? 'auth-page' : ($isApp ? 'app-page' : 'public-page') ?>">
<?php if (!$isAuth && !$isApp): ?><header class="topbar">
<a class="brand" href="landing.php"><span class="brand-mark">P</span><span>Paddle</span><strong>Play</strong></a>
<nav><a href="landing.php">Home</a><a href="#how">How it works</a></nav>
<div class="top-actions"><?php if (logged_in()): ?><span class="welcome"><?= e($_SESSION['full_name'] ?? 'Player') ?></span><a class="btn btn-lime btn-small" href="index.php">Dashboard</a><?php else: ?><a class="nav-login" href="login.php" data-auth-modal="login">Sign in</a><a class="btn btn-lime btn-small" href="register.php" data-auth-modal="register">Create account</a><?php endif; ?><a class="staff-login" href="admin_login.php" data-auth-modal="admin">Admin</a></div>
</header><?php endif; ?>
<main class="<?= $isAuth ? 'auth-shell' : '' ?>">
<?php if ($f=take_flash()): ?><div class="alert <?= e($f[1]) ?>"><?= e($f[0]) ?></div><?php endif; ?>
