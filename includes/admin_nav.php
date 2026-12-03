<?php $currentAdminPage=basename($_SERVER['PHP_SELF']); ?>
<header class="admin-topbar">
 <a class="brand" href="admin.php"><span class="brand-mark">P</span><span>Paddle</span><strong>Play</strong><small>ADMIN</small></a>
 <nav aria-label="Administrator navigation">
  <a class="<?= $currentAdminPage==='admin.php'?'active':'' ?>" href="admin.php">Dashboard</a>
  <a class="<?= $currentAdminPage==='admin_bookings.php'?'active':'' ?>" href="admin_bookings.php">Booking management</a>
  <a class="<?= $currentAdminPage==='admin_courts.php'?'active':'' ?>" href="admin_courts.php">Court management</a>
  <a class="<?= $currentAdminPage==='admin_payments.php'?'active':'' ?>" href="admin_payments.php">Payment management</a>
  <a class="<?= $currentAdminPage==='admin_users.php'?'active':'' ?>" href="admin_users.php">User management</a>
 </nav>
 <div class="admin-user"><span><?= e($_SESSION['admin_name']??'Administrator') ?></span><a href="logout.php">Log out ↗</a></div>
</header>
