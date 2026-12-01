<?php
require_once 'includes/bootstrap.php'; require_admin(); $pageTitle='Admin panel';
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf(); $action=$_POST['action']??'';
 if($action==='add'){
  $n=trim($_POST['court_name']??''); $d=trim($_POST['description']??'');
  if($n===''){ flash('Court name is required.','error'); }
  else { $s=$pdo->prepare("INSERT INTO courts(court_name,description,status) VALUES(?,?,?)"); $s->execute([$n,$d,'available']); flash('Court added.'); }
 } elseif($action==='edit'){
  $id=(int)($_POST['court_id']??0); $n=trim($_POST['court_name']??''); $d=trim($_POST['description']??''); $status=($_POST['status']??'available')==='maintenance'?'maintenance':'available';
  if($id>0 && $n!==''){ $s=$pdo->prepare('UPDATE courts SET court_name=?,description=?,status=? WHERE court_id=?'); $s->execute([$n,$d,$status,$id]); flash('Court details updated.'); } else flash('Please enter a court name.','error');
 } elseif($action==='delete'){
  $id=(int)($_POST['court_id']??0);
  try { $s=$pdo->prepare('DELETE FROM courts WHERE court_id=?'); $s->execute([$id]); flash($s->rowCount()?'Court deleted.':'Court not found.',$s->rowCount()?'success':'error'); }
  catch(PDOException $e){ flash('This court has reservation records and cannot be deleted. Set it to maintenance instead.','error'); }
 } elseif($action==='status'){
  $status=($_POST['status']??'')==='cancelled'?'cancelled':'confirmed';
  $s=$pdo->prepare('UPDATE reservations SET status=? WHERE reservation_id=?'); $s->execute([$status,(int)($_POST['id']??0)]); flash('Reservation status updated.');
 }
 header('Location: admin.php'); exit;
}
$courts=$pdo->query('SELECT * FROM courts ORDER BY court_id')->fetchAll();
$bookings=$pdo->query('SELECT r.*,u.full_name,c.court_name FROM reservations r JOIN users u ON u.user_id=r.user_id JOIN courts c ON c.court_id=r.court_id ORDER BY r.reservation_date DESC,r.start_time DESC LIMIT 100')->fetchAll();
$users=(int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn(); require 'includes/header.php'; ?>
<div class="app-layout"><aside class="sidebar"><span class="side-label">MENU</span><a class="side-link" href="dashboard.php">▦ <span>Overview</span></a><a class="side-link" href="book.php">＋ <span>Book a court</span></a><a class="side-link" href="reservations.php">▤ <span>My reservations</span></a><span class="side-label">MANAGE</span><a class="side-link active" href="admin.php">⚙ <span>Admin panel</span></a><div class="side-bottom"><span class="mini-avatar">A</span><div><strong>Administrator</strong><small>Management</small></div></div></aside>
<section class="app-main"><div class="page-top"><div><span class="eyebrow">CONTROL CENTER</span><h1>Admin <em>overview.</em></h1><p class="muted">Manage courts and keep bookings running smoothly.</p></div></div>
<div class="stat-grid"><div class="stat-card"><span>REGISTERED USERS</span><strong><?= $users ?></strong><small>Player accounts</small></div><div class="stat-card"><span>COURTS</span><strong><?= count($courts) ?></strong><small>Listed facilities</small></div><div class="stat-card"><span>RESERVATIONS</span><strong><?= count($bookings) ?></strong><small>Latest 100 bookings</small></div></div>
<div class="admin-grid"><div class="table-card"><div class="table-title"><h2>Court management · CRUD</h2></div>
<form method="post" class="inline-add"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="add"><input name="court_name" placeholder="New court name" required><input name="description" placeholder="Short description"><button class="btn btn-lime btn-small">Add</button></form>
<div class="court-manage"><?php foreach($courts as $c): ?><form method="post" class="court-edit-row"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="edit"><input type="hidden" name="court_id" value="<?= (int)$c['court_id'] ?>"><input name="court_name" value="<?= e($c['court_name']) ?>" required><input name="description" value="<?= e($c['description']) ?>" placeholder="Description"><select name="status"><option value="available" <?= $c['status']==='available'?'selected':'' ?>>Available</option><option value="maintenance" <?= $c['status']==='maintenance'?'selected':'' ?>>Maintenance</option></select><button class="link-button">Save</button></form>
<form method="post" class="court-delete-row" data-confirm="Delete this court? This is only possible if it has no reservations."><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="court_id" value="<?= (int)$c['court_id'] ?>"><button class="link-button">Delete court</button></form><?php endforeach; ?></div></div>
<div class="table-card"><div class="table-title"><h2>Recent reservations</h2></div><div class="table-scroll"><table><thead><tr><th>PLAYER</th><th>COURT / DATE</th><th>STATUS</th></tr></thead><tbody><?php foreach($bookings as $b): ?><tr><td><?= e($b['full_name']) ?></td><td><?= e($b['court_name']) ?><small class="cell-sub"><?= e($b['reservation_date']) ?></small></td><td><form method="post"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="status"><input type="hidden" name="id" value="<?= (int)$b['reservation_id'] ?>"><select name="status" onchange="this.form.submit()"><option value="confirmed" <?= $b['status']==='confirmed'?'selected':'' ?>>Confirmed</option><option value="cancelled" <?= $b['status']==='cancelled'?'selected':'' ?>>Cancelled</option></select></form></td></tr><?php endforeach; ?></tbody></table></div></div></div></section></div>
<?php require 'includes/footer.php'; ?>
