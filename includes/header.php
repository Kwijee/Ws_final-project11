<?php
$pageTitle = $pageTitle ?? 'PaddlePlay';
$isAuth = in_array(basename($_SERVER['PHP_SELF']), ['login.php','register.php','admin_login.php']);
$isApp = !empty($dashboardBackground) || (!$isAuth && in_array(basename($_SERVER['PHP_SELF']), ['index.php','dashboard.php','book.php','reservations.php','edit_reservation.php','admin.php','admin_bookings.php','admin_courts.php','admin_payments.php','admin_users.php','open_play.php','tournaments.php','profile.php']));
$currentPage = basename($_SERVER['PHP_SELF']);
$isAdminPage = in_array($currentPage, ['admin.php','admin_bookings.php','admin_courts.php','admin_payments.php','admin_users.php']);
?>
<!doctype html><html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($pageTitle) ?> | PaddlePlay</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . '/../assets/css/style.css') ?>"></head><body class="<?= $isAuth ? 'auth-page' : ($isApp ? 'app-page' : 'public-page') ?><?= !empty($landingPage) ? ' landing-page' : '' ?>">
<?php if (!$isAuth && !$isAdminPage): ?><header class="topbar<?= !empty($landingPage) ? ' landing-nav' : '' ?>">
<a class="brand" href="landing.php"><span class="brand-mark">P</span><span>Paddle</span><strong>Play</strong></a>
<nav class="site-nav" aria-label="Main navigation">
 <a class="<?= $currentPage==='landing.php'?'active':'' ?>" href="landing.php">Home</a>
 <a class="<?= $currentPage==='book.php'?'active':'' ?>" href="book.php">Book a Court</a>
 <a class="<?= $currentPage==='programs.php'?'active':'' ?>" href="programs.php">Programs</a>
 <a class="<?= in_array($currentPage,['tournaments.php','open_play.php'])?'active':'' ?>" href="tournaments.php">Events</a>
 <a class="<?= $currentPage==='about.php'?'active':'' ?>" href="about.php">About</a>
</nav>
<div class="top-actions"><?php if (logged_in()): ?><a class="header-dashboard" href="index.php">Dashboard</a><a class="top-avatar" href="profile.php" aria-label="Your profile"><?= e(strtoupper(substr($_SESSION['full_name'] ?? 'P', 0, 1))) ?></a><a class="header-logout" href="logout.php">Log out</a><?php else: ?><a class="nav-login" href="login.php" data-auth-modal="login">Login</a><a class="btn btn-lime btn-small" href="register.php" data-auth-modal="register">Sign Up</a><?php endif; ?></div>
</header><?php endif; ?>
<main class="<?= $isAuth ? 'auth-shell' : '' ?>">
<?php if ($f=take_flash()): ?><div class="alert <?= e($f[1]) ?>"><?= e($f[0]) ?></div><?php endif; ?>
