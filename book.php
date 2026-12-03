<?php
require_once 'includes/bootstrap.php';
require_app_access();
$pageTitle='Book a court';
$error='';
$courts=$pdo->query("SELECT * FROM courts WHERE status='available' ORDER BY court_id")->fetchAll();
$courtId=(int)($_POST['court_id']??$_GET['court_id']??($courts[0]['court_id']??0));
$selectedDate=$_POST['reservation_date']??$_GET['date']??date('Y-m-d');
$selectedTime=$_POST['time_slot']??'';
$selectedMethod=$_POST['payment_method']??'';
$guestName=trim($_POST['guest_name']??($_SESSION['guest_name']??''));
$guestEmail=strtolower(trim($_POST['guest_email']??($_SESSION['guest_email']??'')));
$reserved=[];
if($courtId && preg_match('/^\d{4}-\d{2}-\d{2}$/',$selectedDate)){
 $busy=$pdo->prepare("SELECT start_time,end_time FROM bookings WHERE court_id=? AND reservation_date=? AND status IN ('pending_payment','confirmed')");
 $busy->execute([$courtId,$selectedDate]);
 $reserved=$busy->fetchAll();
}
$validDate=static function($value){
 $date=DateTimeImmutable::createFromFormat('!Y-m-d',$value);
 return $date && $date->format('Y-m-d')===$value;
};
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();
 if(!$courtId || !$validDate($selectedDate) || $selectedDate<date('Y-m-d') || !preg_match('/^(0[8-9]|1[0-9]|2[0-3]):00$/',$selectedTime) || ($selectedDate===date('Y-m-d') && $selectedTime<=date('H:00'))){
  $error='Choose an available court, a valid date, and an available hourly slot from 8:00 AM to midnight.';
 }elseif(!in_array($selectedMethod,['card','wallet','cash'],true)){
  $error='Select a payment method before confirming your booking.';
 }elseif(!logged_in() && ($guestName==='' || strlen($guestName)>100 || strlen($guestEmail)>190 || !filter_var($guestEmail,FILTER_VALIDATE_EMAIL))){
  $error='Enter your name and a valid email address to confirm a guest booking.';
 }else{
  try{
   $pdo->beginTransaction();
   $lock=$pdo->prepare("SELECT court_id FROM courts WHERE court_id=? AND status='available' FOR UPDATE");
   $lock->execute([$courtId]);
   if(!$lock->fetchColumn()){
    $error='This court is not currently available. Choose another court.';
    $pdo->rollBack();
   }else{
    $endTime=date('H:i:s',strtotime($selectedTime.' +1 hour'));
    $check=$pdo->prepare("SELECT COUNT(*) FROM bookings WHERE court_id=? AND reservation_date=? AND status IN ('pending_payment','confirmed') AND (start_time=? OR (start_time<? AND end_time>?))");
    $check->execute([$courtId,$selectedDate,$selectedTime.':00',$selectedTime.':00',$selectedTime.':00']);
    if($check->fetchColumn()){
     $error='That slot is no longer available. Please choose another time.';
     $pdo->rollBack();
    }else{
     $price=(int)substr($selectedTime,0,2)>=16?25.00:18.00;
     $insert=$pdo->prepare("INSERT INTO bookings(user_id,guest_name,guest_email,court_id,reservation_date,start_time,end_time,booking_price,status) VALUES(?,?,?,?,?,?,?,?,'pending_payment')");
     $insert->execute([logged_in()?$_SESSION['user_id']:null,logged_in()?null:$guestName,logged_in()?null:$guestEmail,$courtId,$selectedDate,$selectedTime.':00',$endTime,$price]);
     $bookingId=(int)$pdo->lastInsertId();
     $payment=$pdo->prepare("INSERT INTO payments(booking_id,amount,method,status) VALUES(?,?,?,'pending')");
     $payment->execute([$bookingId,$price,$selectedMethod]);
     $pdo->commit();
     if(!logged_in()){
      $_SESSION['guest_name']=$guestName;
      $_SESSION['guest_email']=$guestEmail;
      $_SESSION['full_name']=$guestName;
      $_SESSION['email']=$guestEmail;
     }
     flash('Booking saved. Payment is pending; it will be marked paid only after payment is verified.');
     header('Location: reservations.php');
     exit;
    }
   }
  }catch(Throwable $e){
   if($pdo->inTransaction()) $pdo->rollBack();
   throw $e;
  }
 }
}
$courtName='Choose a court';
foreach($courts as $court){ if((int)$court['court_id']===$courtId) $courtName=$court['court_name']; }
$dates=[];
for($offset=0;$offset<7;$offset++){
 $date=(new DateTimeImmutable('today'))->modify("+$offset days");
 $dates[]=['value'=>$date->format('Y-m-d'),'day'=>$date->format('D'),'number'=>$date->format('j'),'month'=>$date->format('M')];
}
$hours=range(8,23);
require 'includes/header.php';
?>
<div class="app-layout"><section class="app-main booking-main">
 <div class="booking-heading"><div><span class="eyebrow">MAKE ROOM FOR A GOOD GAME</span><h1>Book your <em>court.</em></h1><p class="muted">Choose a court, date, and one-hour slot from 8:00 AM through midnight.</p></div></div>
 <?php if($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
 <form method="post" class="court-booking-form" id="booking-form">
  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
  <input id="booking-date" type="hidden" name="reservation_date" value="<?= e($selectedDate) ?>">
  <input id="booking-time-slot" type="hidden" name="time_slot" value="<?= e($selectedTime) ?>">
  <section class="schedule-card">
   <div class="booking-form-title"><span>01</span><div><h2>Court booking schedule</h2><p>Select a court and date to see live availability.</p></div></div>
   <?php if(!$courts): ?><div class="booking-unavailable"><strong>No courts are available right now.</strong><span>Please check back later or contact the facility.</span></div><?php else: ?>
   <label class="booking-field">Choose a court<select id="booking-court" name="court_id" required><?php foreach($courts as $c): ?><option value="<?= (int)$c['court_id'] ?>" <?= (int)$c['court_id']===$courtId?'selected':'' ?>><?= e($c['court_name']) ?></option><?php endforeach; ?></select></label>
   <div class="booking-field"><span>Choose a date</span><div class="date-strip"><?php foreach($dates as $date): ?><a class="date-chip <?= $date['value']===$selectedDate?'selected':'' ?>" href="book.php?court_id=<?= $courtId ?>&amp;date=<?= e($date['value']) ?>"><small><?= e($date['day']) ?></small><strong><?= e($date['number']) ?></strong><small><?= e($date['month']) ?></small></a><?php endforeach; ?></div></div>
   <div class="booking-field"><span>Available time slots</span><div class="time-slot-grid"><?php foreach($hours as $hour): $startTime=sprintf('%02d:00',$hour); $endTime=date('H:i',strtotime($startTime.' +1 hour')); $isBusy=false; foreach($reserved as $interval){ if($interval['start_time']===$startTime.':00' || ($interval['start_time']<$startTime.':00' && $interval['end_time']>$startTime.':00')) $isBusy=true; } $isPast=$selectedDate===date('Y-m-d') && $hour<=(int)date('G'); $peak=$hour>=16; $price=$peak?25:18; ?><button type="button" class="time-slot <?= $isBusy?'unavailable':($isPast?'passed':'available') ?> <?= $selectedTime===$startTime?'selected':'' ?>" data-time="<?= $startTime ?>" data-end="<?= $endTime ?>" data-price="<?= $price ?>" <?= $isBusy||$isPast?'disabled':'' ?>><span><?= e(date('g:i A',strtotime($startTime))) ?>–<?= e(date('g:i A',strtotime($startTime.' +1 hour'))) ?></span><?php if($isBusy): ?><small>Reserved</small><?php elseif($isPast): ?><small>Passed</small><?php else: ?><small>$<?= $price ?> · <?= $peak?'Peak':'Off-peak' ?></small><?php endif; ?></button><?php endforeach; ?></div><span class="slot-legend"><i class="legend-available"></i> Available <i class="legend-selected"></i> Selected <i class="legend-unavailable"></i> Reserved / passed</span></div>
   <?php endif; ?>
  </section>
  <section class="payment-section" id="payment-section" aria-labelledby="payment-title">
   <div class="booking-form-title"><span>02</span><div><h2 id="payment-title">Payment</h2><p>Choose your payment method and review the booking before confirming.</p></div></div>
   <div class="payment-review"><div><span>COURT</span><strong id="summary-court"><?= e($courtName) ?></strong></div><div><span>DATE</span><strong id="summary-date"><?= $validDate($selectedDate)?e(date('D, M j',strtotime($selectedDate))):'Choose a date' ?></strong></div><div><span>TIME SLOT</span><strong id="summary-time">Select an available slot</strong></div><div><span>TOTAL</span><strong id="summary-price">Select a slot</strong></div></div>
   <?php if(!logged_in()): ?><div class="guest-inline-fields"><label class="booking-field" for="guest-name">Your name<input id="guest-name" name="guest_name" type="text" autocomplete="name" maxlength="100" value="<?= e($guestName) ?>" required></label><label class="booking-field" for="guest-email">Email address<input id="guest-email" name="guest_email" type="email" autocomplete="email" maxlength="190" value="<?= e($guestEmail) ?>" required></label></div><?php endif; ?>
   <label class="booking-field">Payment method<select name="payment_method" id="payment-method" required><option value="">Select a payment method</option><option value="card" <?= $selectedMethod==='card'?'selected':'' ?>>Card (payment verification required)</option><option value="wallet" <?= $selectedMethod==='wallet'?'selected':'' ?>>Digital wallet (payment verification required)</option><option value="cash" <?= $selectedMethod==='cash'?'selected':'' ?>>Pay at venue</option></select></label>
   <div class="payment-status"><span>PAYMENT STATUS</span><strong id="payment-status">Pending selection</strong><small>Payment is recorded as pending until verified. No payment is charged by this demo.</small></div>
   <button class="btn btn-lime booking-submit" id="confirm-payment" disabled>Confirm booking &amp; payment ↗</button>
  </section>
 </form>
</section></div>
<?php require 'includes/app_nav.php'; require 'includes/footer.php'; ?>
