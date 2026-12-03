<?php
require_once 'includes/bootstrap.php'; require_admin(); $pageTitle='Court management';
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf(); $action=$_POST['action']??'';
 if($action==='save'){
  $id=(int)($_POST['court_id']??0); $name=trim($_POST['court_name']??''); $description=trim($_POST['description']??'');
  $status=$_POST['status']??'';
  if($name==='' || !in_array($status,['available','occupied','maintenance'],true)) flash('Enter a court name and valid availability status.','error');
  else{ $update=$pdo->prepare('UPDATE courts SET court_name=?,description=?,status=? WHERE court_id=?'); $update->execute([$name,$description,$status,$id]); flash($update->rowCount()?'Court details updated.':'No court details changed.'); }
 }elseif($action==='add'){
  $name=trim($_POST['court_name']??''); $description=trim($_POST['description']??'');
  if($name==='') flash('Court name is required.','error');
  elseif((int)$pdo->query('SELECT COUNT(*) FROM courts')->fetchColumn()>=5) flash('The venue has a five-court capacity.','error');
  else{ $insert=$pdo->prepare("INSERT INTO courts(court_name,description,status) VALUES(?,?,'available')"); $insert->execute([$name,$description]); flash('Court added.'); }
 }elseif($action==='delete'){
  $id=(int)($_POST['court_id']??0);
  try{ $delete=$pdo->prepare('DELETE FROM courts WHERE court_id=?'); $delete->execute([$id]); flash($delete->rowCount()?'Court deleted.':'Court not found.',$delete->rowCount()?'success':'error'); }
  catch(PDOException $e){ flash('This court has booking records and cannot be deleted. Mark it unavailable instead.','error'); }
 }
 header('Location: admin_courts.php'); exit;
}
$courts=$pdo->query("SELECT c.*,(SELECT COUNT(*) FROM bookings b WHERE b.court_id=c.court_id AND b.status IN ('pending_payment','confirmed') AND b.reservation_date>=CURDATE()) AS active_bookings FROM courts c ORDER BY c.court_id")->fetchAll();
require 'includes/header.php'; require 'includes/admin_nav.php'; ?>
<div class="app-layout"><section class="app-main admin-main"><div class="page-top"><div><span class="eyebrow">FACILITY AVAILABILITY</span><h1>Court <em>management.</em></h1><p class="muted">Manage five court records and immediately block unavailable courts from new bookings.</p></div></div>
<?php if($f=take_flash()): ?><div class="alert <?= e($f[1]) ?>"><?= e($f[0]) ?></div><?php endif; ?>
<?php if(count($courts)<5): ?><details class="admin-add-panel"><summary class="btn btn-lime">＋ Add court</summary><form method="post" class="admin-form-grid"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="add"><label>Court name<input name="court_name" maxlength="100" required></label><label>Description<input name="description" maxlength="255"></label><button class="btn btn-lime">Add available court</button></form></details><?php endif; ?>
<div class="court-grid admin-court-grid"><?php foreach($courts as $court): ?><article class="admin-court-card"><div class="admin-court-header"><span class="court-number"><?= (int)$court['court_id'] ?></span><span class="status <?= e($court['status']==='available'?'open':($court['status']==='occupied'?'pending':'cancelled')) ?>"><?= e(ucfirst($court['status'])) ?></span></div><form method="post" class="form-stack admin-court-form"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="save"><input type="hidden" name="court_id" value="<?= (int)$court['court_id'] ?>"><label>Court name<input name="court_name" value="<?= e($court['court_name']) ?>" maxlength="100" required></label><label>Description<input name="description" value="<?= e($court['description']??'') ?>" maxlength="255"></label><label>Availability<select name="status"><option value="available" <?= $court['status']==='available'?'selected':'' ?>>Available</option><option value="occupied" <?= $court['status']==='occupied'?'selected':'' ?>>Occupied / blocked</option><option value="maintenance" <?= $court['status']==='maintenance'?'selected':'' ?>>Maintenance</option></select></label><p class="muted"><?= (int)$court['active_bookings'] ?> pending or confirmed booking(s) from today onward.</p><button class="btn btn-lime">Save court</button></form><?php if(!$court['active_bookings']): ?><form method="post" data-confirm="Delete this court?"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="court_id" value="<?= (int)$court['court_id'] ?>"><button class="link-button">Delete court</button></form><?php endif; ?></article><?php endforeach; ?></div>
</section></div>
<?php require 'includes/footer.php'; ?>
