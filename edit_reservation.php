<?php
require_once 'includes/bootstrap.php'; require_login(); $pageTitle='Edit booking';
$id=(int)($_GET['id']??$_POST['booking_id']??0);
$query=$pdo->prepare("SELECT b.*,p.status AS payment_status FROM bookings b JOIN payments p ON p.booking_id=b.booking_id WHERE b.booking_id=? AND b.user_id=? AND b.status='pending_payment'");
$query->execute([$id,$_SESSION['user_id']]); $booking=$query->fetch();
if(!$booking || $booking['payment_status']!=='pending'){ http_response_code(404); exit('Only pending bookings can be edited.'); }
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf(); $courtId=(int)($_POST['court_id']??0); $date=$_POST['reservation_date']??''; $time=$_POST['time_slot']??'';
 $validDate=DateTimeImmutable::createFromFormat('!Y-m-d',$date);
 if(!$courtId || !$validDate || $validDate->format('Y-m-d')!==$date || $date<date('Y-m-d') || !preg_match('/^(0[8-9]|1[0-9]|2[0-3]):00$/',$time) || ($date===date('Y-m-d') && $time<=date('H:00'))){
  $error='Choose a future date and available hourly slot from 8:00 AM to midnight.';
 }else{
  try{
   $pdo->beginTransaction();
   $lock=$pdo->prepare("SELECT court_id FROM courts WHERE court_id=? AND status='available' FOR UPDATE"); $lock->execute([$courtId]);
   if(!$lock->fetchColumn()){ $error='That court is unavailable.'; $pdo->rollBack(); }
   else{
    $check=$pdo->prepare("SELECT COUNT(*) FROM bookings WHERE court_id=? AND reservation_date=? AND booking_id<>? AND status IN ('pending_payment','confirmed') AND (start_time=? OR (start_time<? AND end_time>?))");
    $check->execute([$courtId,$date,$id,$time.':00',$time.':00',$time.':00']);
    if($check->fetchColumn()){ $error='That slot is already reserved. Choose another.'; $pdo->rollBack(); }
    else{
     $price=(int)substr($time,0,2)>=16?25.00:18.00;
     $update=$pdo->prepare("UPDATE bookings SET court_id=?,reservation_date=?,start_time=?,end_time=?,booking_price=? WHERE booking_id=? AND user_id=? AND status='pending_payment'");
     $update->execute([$courtId,$date,$time.':00',date('H:i:s',strtotime($time.' +1 hour')),$price,$id,$_SESSION['user_id']]);
     $payment=$pdo->prepare("UPDATE payments SET amount=? WHERE booking_id=? AND status='pending'"); $payment->execute([$price,$id]);
     $pdo->commit(); flash('Pending booking updated. Payment remains pending until verified.'); header('Location: reservations.php'); exit;
    }
   }
  }catch(Throwable $e){ if($pdo->inTransaction()) $pdo->rollBack(); throw $e; }
 }
}
$courtQuery=$pdo->prepare("SELECT court_id,court_name FROM courts WHERE status='available' OR court_id=? ORDER BY court_id"); $courtQuery->execute([$booking['court_id']]); $courts=$courtQuery->fetchAll();
require 'includes/header.php'; ?>
<div class="app-layout"><section class="app-main narrow-main"><span class="eyebrow">CHANGE YOUR PLANS</span><h1>Edit <em>booking.</em></h1><p class="muted">Only unpaid pending bookings can be changed. Paid bookings require administrator support.</p>
<?php if($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
<form method="post" class="booking-form-card"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="booking_id" value="<?= (int)$id ?>">
<label class="booking-field">Court<select name="court_id" required><?php foreach($courts as $court): ?><option value="<?= (int)$court['court_id'] ?>" <?= (int)$court['court_id']===(int)$booking['court_id']?'selected':'' ?>><?= e($court['court_name']) ?></option><?php endforeach; ?></select></label>
<label class="booking-field">Date<input type="date" name="reservation_date" min="<?= e(date('Y-m-d')) ?>" value="<?= e($booking['reservation_date']) ?>" required></label>
<label class="booking-field">Time slot<select name="time_slot" required><?php for($hour=8;$hour<24;$hour++): $slot=sprintf('%02d:00',$hour); ?><option value="<?= $slot ?>" <?= $booking['start_time']===$slot.':00'?'selected':'' ?>><?= e(date('g:i A',strtotime($slot))) ?>–<?= e(date('g:i A',strtotime($slot.' +1 hour'))) ?></option><?php endfor; ?></select></label>
<div class="payment-status"><span>PAYMENT</span><strong>Pending verification · $<?= e(number_format((float)$booking['booking_price'],2)) ?></strong></div><button class="btn btn-lime">Save booking changes ↗</button><a class="text-link" href="reservations.php">← Back to bookings</a></form></section></div>
<?php require 'includes/app_nav.php'; require 'includes/footer.php'; ?>
