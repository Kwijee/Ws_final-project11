<?php
require_once 'includes/bootstrap.php'; require_login(); $pageTitle='Edit reservation';
$id=(int)($_GET['id']??$_POST['reservation_id']??0);
$q=$pdo->prepare("SELECT * FROM reservations WHERE reservation_id=? AND user_id=? AND status='confirmed'");
$q->execute([$id,$_SESSION['user_id']]); $reservation=$q->fetch();
if(!$reservation){ http_response_code(404); exit('Reservation not found or no longer editable.'); }
$courts=$pdo->query("SELECT * FROM courts WHERE status='available' ORDER BY court_id")->fetchAll(); $error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf(); $court=(int)($_POST['court_id']??0); $date=$_POST['reservation_date']??''; $start=$_POST['start_time']??''; $end=$_POST['end_time']??'';
 if(!$court || !preg_match('/^\\d{4}-\\d{2}-\\d{2}$/',$date) || $date<date('Y-m-d') || !preg_match('/^(0[8-9]|1[0-9]|20):00$/',$start) || !preg_match('/^(0[9]|1[0-9]|20):00$/',$end) || $end<=$start) $error='Please enter a valid date and time between 8:00 AM and 8:00 PM.';
 else {
  $check=$pdo->prepare("SELECT COUNT(*) FROM reservations WHERE court_id=? AND reservation_date=? AND status='confirmed' AND reservation_id<>? AND start_time < ? AND end_time > ?");
  $check->execute([$court,$date,$id,$end,$start]);
  if($check->fetchColumn()) $error='That time overlaps another confirmed reservation.';
  else { $u=$pdo->prepare("UPDATE reservations SET court_id=?,reservation_date=?,start_time=?,end_time=? WHERE reservation_id=? AND user_id=? AND status='confirmed'");
   $u->execute([$court,$date,$start,$end,$id,$_SESSION['user_id']]); flash('Reservation updated successfully.'); header('Location: reservations.php'); exit; }
 }
}
require 'includes/header.php'; ?>
<div class="app-layout"><aside class="sidebar"><span class="side-label">MENU</span><a class="side-link" href="dashboard.php">▦ <span>Overview</span></a><a class="side-link" href="book.php">＋ <span>Book a court</span></a><a class="side-link active" href="reservations.php">▤ <span>My reservations</span></a></aside>
<section class="app-main narrow-main"><span class="eyebrow">CHANGE YOUR PLANS</span><h1>Edit <em>reservation.</em></h1><p class="muted">Update your court and playing schedule.</p>
<?php if($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
<form method="post" class="booking-panel"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="reservation_id" value="<?= (int)$id ?>"><div class="booking-photo"></div><div class="form-stack">
<label>Select a court<select name="court_id"><?php foreach($courts as $c): ?><option value="<?= (int)$c['court_id'] ?>" <?= (int)$c['court_id']===(int)$reservation['court_id']?'selected':'' ?>><?= e($c['court_name']) ?></option><?php endforeach; ?></select></label>
<label>Reservation date<input type="date" name="reservation_date" min="<?= date('Y-m-d') ?>" value="<?= e($reservation['reservation_date']) ?>" required></label>
<div class="form-row"><label>Start time<select name="start_time"><?php for($h=8;$h<20;$h++): $t=sprintf('%02d:00',$h); ?><option value="<?= $t ?>" <?= $reservation['start_time']===$t?'selected':'' ?>><?= date('g:i A',strtotime($t)) ?></option><?php endfor; ?></select></label>
<label>End time<select name="end_time"><?php for($h=9;$h<=20;$h++): $t=sprintf('%02d:00',$h); ?><option value="<?= $t ?>" <?= $reservation['end_time']===$t?'selected':'' ?>><?= date('g:i A',strtotime($t)) ?></option><?php endfor; ?></select></label></div>
<button class="btn btn-lime btn-wide">Save changes ↗</button><a class="text-link" href="reservations.php">← Back to reservations</a></div></form></section></div>
<?php require 'includes/footer.php'; ?>
