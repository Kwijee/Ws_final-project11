<?php
$pageTitle = $pageTitle ?? 'PaddlePlay';
$isAuth = in_array(basename($_SERVER['PHP_SELF']), ['login.php','register.php']);
$isWelcome = !empty($welcomeScreen);
$isApp = !$isAuth && in_array(basename($_SERVER['PHP_SELF']), ['dashboard.php','book.php','reservations.php','edit_reservation.php','admin.php']);
?>
<!doctype html><html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($pageTitle) ?> | PaddlePlay</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css"></head><body class="<?= $isWelcome ? 'welcome-page' : ($isAuth ? 'auth-page' : ($isApp ? 'app-page' : 'public-page')) ?>">
<?php if (!$isAuth && !$isWelcome): ?><header class="topbar">
<a class="brand" href="index.php"><span class="brand-mark">P</span><span>Paddle</span><strong>Play</strong></a>
<nav><a href="index.php">Home</a><?php if (logged_in()): ?><a href="dashboard.php">Dashboard</a><a href="reservations.php">My reservations</a><?php endif; ?></nav>
<div class="top-actions"><?php if (logged_in()): ?><span class="top-bell" aria-label="Notifications"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg></span><span class="top-avatar"><?= e(strtoupper(substr($_SESSION['full_name'],0,1))) ?></span><span class="welcome"><?= e($_SESSION['full_name'] ?? 'Player') ?></span><a class="top-logout" href="logout.php" title="Log out">↗</a><?php else: ?><a class="nav-login" href="login.php">Log in</a><a class="btn btn-lime btn-small" href="register.php">Sign up</a><?php endif; ?></div>
</header><?php endif; ?>
<main class="<?= $isAuth ? 'auth-shell' : '' ?>">
<?php if ($f=take_flash()): ?><div class="alert <?= e($f[1]) ?>"><?= e($f[0]) ?></div><?php endif; ?>
