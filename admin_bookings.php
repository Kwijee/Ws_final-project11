<?php
require_once 'includes/bootstrap.php'; require_admin(); $pageTitle='Booking management'; $error='';
$validDate=static function($value){ if(!is_string($value)) return false; $date=DateTimeImmutable::createFromFormat('!Y-m-d',$value); return $date && $date->format('Y-m-d')===$value; };
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();
 $action=$_POST['action']??'';
 $id=(int)($_POST['booking_id']??0);
 try{
  if($action==='add' || $action==='update'){
   $courtId=(int)($_POST['court_id']??0); $dateInput=$_POST['reservation_date']??''; $timeInput=$_POST['time_slot']??''; $durationInput=$_POST['duration_hours']??null;
   $date=is_string($dateInput)?$dateInput:''; $time=is_string($timeInput)?$timeInput:''; $durationHours=is_string($durationInput)?filter_var($durationInput,FILTER_VALIDATE_INT):false;
   $validTime=(bool)preg_match('/^(0[8-9]|1[0-9]|2[0-3]):00$/',$time); $startHour=$validTime?(int)substr($time,0,2):0;
   if(!$courtId || !$validDate($date) || $date<date('Y-m-d') || !$validTime || ($date===date('Y-m-d') && $time<=date('H:00')) || $durationHours===false || $durationHours<1 || $durationHours>24-$startHour){
    throw new DomainException('Choose a valid court, future date, and consecutive duration within 8:00 AM to midnight.');
   }
   $method=$_POST['payment_method']??'cash';
   if($action==='add' && !in_array($method,['online','cash'],true)) throw new DomainException('Choose a valid payment method.');
   $pdo->beginTransaction();
   $lock=$pdo->prepare("SELECT court_id FROM courts WHERE court_id=? AND status='available' FOR UPDATE"); $lock->execute([$courtId]);
   if(!$lock->fetchColumn()) throw new DomainException('That court is blocked or unavailable.');
   $end=date('H:i:s',strtotime($time.' +'.$durationHours.' hours'));
   $overlapEnd=$end==='00:00:00'?'24:00:00':$end;
   $check=$pdo->prepare("SELECT COUNT(*) FROM bookings WHERE court_id=? AND reservation_date=? AND status IN ('pending_payment','confirmed') AND booking_id<>? AND start_time<? AND (end_time>? OR end_time='00:00:00')");
   $check->execute([$courtId,$date,$id,$overlapEnd,$time.':00']);
   if($check->fetchColumn()) throw new DomainException('That time slot is already occupied.');
   $price=booking_price_for_period($time,$durationHours);
   if($action==='add'){
    $name=trim($_POST['customer_name']??''); $email=strtolower(trim($_POST['customer_email']??''));
    if($name==='' || !filter_var($email,FILTER_VALIDATE_EMAIL)) throw new DomainException('Enter the customer name and a valid email address.');
    $userQuery=$pdo->prepare("SELECT user_id FROM users WHERE email=? AND role='player'"); $userQuery->execute([$email]); $userId=$userQuery->fetchColumn();
    $insert=$pdo->prepare("INSERT INTO bookings(user_id,guest_name,guest_email,court_id,reservation_date,start_time,end_time,booking_price,status) VALUES(?,?,?,?,?,?,?,?,'pending_payment')");
    $insert->execute([$userId?:null,$userId?null:$name,$userId?null:$email,$courtId,$date,$time.':00',$end,$price]);
    $bookingId=(int)$pdo->lastInsertId();
    $payment=$pdo->prepare("INSERT INTO payments(booking_id,amount,method,status) VALUES(?,?,?,'pending')"); $payment->execute([$bookingId,$price,$method]);
    $pdo->commit(); flash('Booking added. Payment remains pending until verified.');
   }else{
    $existing=$pdo->prepare("SELECT b.status,p.status AS payment_status FROM bookings b LEFT JOIN payments p ON p.booking_id=b.booking_id WHERE b.booking_id=? FOR UPDATE"); $existing->execute([$id]); $booking=$existing->fetch();
    if(!$booking || $booking['status']==='cancelled') throw new DomainException('This booking cannot be edited.');
    if($booking['payment_status']==='paid') throw new DomainException('Paid bookings cannot be edited; cancel or refund them first.');
    $update=$pdo->prepare('UPDATE bookings SET court_id=?,reservation_date=?,start_time=?,end_time=?,booking_price=? WHERE booking_id=?'); $update->execute([$courtId,$date,$time.':00',$end,$price,$id]);
    $updatePayment=$pdo->prepare("UPDATE payments SET amount=? WHERE booking_id=? AND status IN ('pending','failed')"); $updatePayment->execute([$price,$id]);
    $pdo->commit(); flash('Booking details updated. Payment remains pending.');
   }
  }elseif($action==='cancel'){
   $update=$pdo->prepare("UPDATE bookings SET status='cancelled' WHERE booking_id=? AND status IN ('pending_payment','confirmed')"); $update->execute([$id]);
   flash($update->rowCount()?'Booking cancelled.':'Booking was not found or is already cancelled.',$update->rowCount()?'success':'error');
  }elseif($action==='confirm'){
   $pdo->beginTransaction();
   $find=$pdo->prepare('SELECT b.court_id,b.reservation_date,b.start_time,b.end_time,p.status AS payment_status FROM bookings b LEFT JOIN payments p ON p.booking_id=b.booking_id WHERE b.booking_id=? FOR UPDATE'); $find->execute([$id]); $booking=$find->fetch();
   if(!$booking || $booking['payment_status']!=='paid') throw new DomainException('Only a booking with verified payment can be confirmed.');
   $courtLock=$pdo->prepare('SELECT court_id FROM courts WHERE court_id=? FOR UPDATE'); $courtLock->execute([$booking['court_id']]);
   $overlapEnd=$booking['end_time']==='00:00:00'?'24:00:00':$booking['end_time'];
   $check=$pdo->prepare("SELECT COUNT(*) FROM bookings WHERE court_id=? AND reservation_date=? AND status='confirmed' AND booking_id<>? AND start_time<? AND (end_time>? OR end_time='00:00:00')"); $check->execute([$booking['court_id'],$booking['reservation_date'],$id,$overlapEnd,$booking['start_time']]);
   if($check->fetchColumn()) throw new DomainException('Another confirmed booking now occupies this slot.');
   $update=$pdo->prepare("UPDATE bookings SET status='confirmed' WHERE booking_id=?"); $update->execute([$id]); $pdo->commit(); flash('Verified booking confirmed.');
  }elseif($action==='delete'){
   $check=$pdo->prepare("SELECT b.status,p.status AS payment_status FROM bookings b LEFT JOIN payments p ON p.booking_id=b.booking_id WHERE b.booking_id=?"); $check->execute([$id]); $booking=$check->fetch();
   if(!$booking || $booking['status']!=='cancelled' || in_array($booking['payment_status'],['paid','refunded'],true)) throw new DomainException('Only cancelled bookings without paid or refunded payments can be deleted.');
   $delete=$pdo->prepare('DELETE FROM bookings WHERE booking_id=?'); $delete->execute([$id]); flash('Cancelled booking deleted.');
  }
 }catch(DomainException $e){
  if($pdo->inTransaction()) $pdo->rollBack();
  flash($e->getMessage(),'error');
 }catch(Throwable $e){
  if($pdo->inTransaction()) $pdo->rollBack();
  throw $e;
 }
 header('Location: admin_bookings.php'); exit;
}
$courts=$pdo->query("SELECT court_id,court_name FROM courts WHERE status='available' ORDER BY court_id")->fetchAll();
$search=trim($_GET['q']??''); $status=$_GET['status']??''; $dateFilter=$_GET['date']??'';
$where=[]; $params=[];
if($search!==''){ $where[]="(COALESCE(u.full_name,b.guest_name,'Guest') LIKE ? OR COALESCE(u.email,b.guest_email,'') LIKE ? OR c.court_name LIKE ?)"; $like='%'.$search.'%'; array_push($params,$like,$like,$like); }
if(in_array($status,['pending_payment','confirmed','cancelled'],true)){ $where[]='b.status=?'; $params[]=$status; }
if($validDate($dateFilter)){ $where[]='b.reservation_date=?'; $params[]=$dateFilter; }
$sql="SELECT b.*,c.court_name,COALESCE(u.full_name,b.guest_name,'Guest') AS customer_name,COALESCE(u.email,b.guest_email,'') AS customer_email,p.payment_id,p.method,p.status AS payment_status FROM bookings b JOIN courts c ON c.court_id=b.court_id LEFT JOIN users u ON u.user_id=b.user_id LEFT JOIN payments p ON p.booking_id=b.booking_id";
if($where) $sql.=' WHERE '.implode(' AND ',$where);
$sql.=' ORDER BY b.reservation_date DESC,b.start_time DESC LIMIT 300';
$stmt=$pdo->prepare($sql); $stmt->execute($params); $bookings=$stmt->fetchAll();
require 'includes/header.php'; require 'includes/admin_nav.php'; ?>
<div class="app-layout"><section class="app-main admin-main">
 <div class="page-top"><div><span class="eyebrow">RESERVATION CONTROL</span><h1>Booking <em>management.</em></h1><p class="muted">Search, add, edit, confirm, or cancel player and guest bookings.</p></div></div>
 <?php if($f=take_flash()): ?><div class="alert <?= e($f[1]) ?>"><?= e($f[0]) ?></div><?php endif; ?>
 <details class="admin-add-panel"><summary class="btn btn-lime">＋ Add booking</summary><form method="post" class="admin-form-grid"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="add"><label>Customer name<input name="customer_name" maxlength="100" required></label><label>Contact email<input type="email" name="customer_email" required></label><label>Court<select name="court_id" required><?php foreach($courts as $court): ?><option value="<?= (int)$court['court_id'] ?>"><?= e($court['court_name']) ?></option><?php endforeach; ?></select></label><label>Date<input type="date" name="reservation_date" min="<?= e(date('Y-m-d')) ?>" required></label><label>Time slot<select name="time_slot" required><?php for($hour=8;$hour<24;$hour++): $slot=sprintf('%02d:00',$hour); ?><option value="<?= $slot ?>"><?= e(date('g:i A',strtotime($slot))) ?>–<?= e(date('g:i A',strtotime($slot.' +1 hour'))) ?></option><?php endfor; ?></select></label><label>Duration<select name="duration_hours"><?php for($duration=1;$duration<=16;$duration++): ?><option value="<?= $duration ?>"><?= $duration ?> <?= $duration===1?'hour':'hours' ?></option><?php endfor; ?></select></label><label>Payment method<select name="payment_method"><option value="cash">Pay at venue</option><option value="online">Online payment (coming soon)</option></select></label><button class="btn btn-lime">Save pending booking</button><small>New admin-created bookings and payments remain pending verification.</small></form></details>
 <form method="get" class="admin-filter"><input name="q" value="<?= e($search) ?>" placeholder="Search customer, email, or court"><select name="status"><option value="">All booking statuses</option><?php foreach(['pending_payment'=>'Pending payment','confirmed'=>'Confirmed','cancelled'=>'Cancelled'] as $value=>$label): ?><option value="<?= e($value) ?>" <?= $status===$value?'selected':'' ?>><?= e($label) ?></option><?php endforeach; ?></select><input type="date" name="date" value="<?= e($dateFilter) ?>"><button class="btn btn-dark">Filter</button><a class="text-link" href="admin_bookings.php">Clear</a></form>
 <div class="table-card"><div class="table-title"><h2>Bookings</h2><span><?= count($bookings) ?> records (maximum 300 shown)</span></div><div class="table-scroll"><table><thead><tr><th>BOOKED BY / CONTACT</th><th>COURT</th><th>DATE / SLOT</th><th>PRICE</th><th>BOOKING</th><th>PAYMENT</th><th>ACTIONS</th></tr></thead><tbody>
 <?php foreach($bookings as $booking): ?><tr><td><strong><?= e($booking['customer_name']) ?></strong><small class="cell-sub"><?= e($booking['customer_email']) ?></small></td><td><?= e($booking['court_name']) ?></td><td><?= e(date('M j, Y',strtotime($booking['reservation_date']))) ?><small class="cell-sub"><?= e(date('g:i A',strtotime($booking['start_time']))) ?>–<?= e(date('g:i A',strtotime($booking['end_time']))) ?></small></td><td>$<?= e(number_format((float)$booking['booking_price'],2)) ?></td><td><span class="status <?= e($booking['status']==='pending_payment'?'pending':$booking['status']) ?>"><?= e(ucwords(str_replace('_',' ',$booking['status']))) ?></span></td><td><span class="status <?= e($booking['payment_status']??'pending') ?>"><?= e(ucfirst($booking['payment_status']??'Missing')) ?></span></td><td class="admin-row-actions">
 <?php if($booking['status']!=='cancelled' && $booking['payment_status']!=='paid'): $bookingDuration=(int)substr($booking['end_time'],0,2)-(int)substr($booking['start_time'],0,2); if($bookingDuration<=0) $bookingDuration+=24; ?><details><summary class="link-button">Edit</summary><form method="post" class="admin-edit-form"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="update"><input type="hidden" name="booking_id" value="<?= (int)$booking['booking_id'] ?>"><label>Court<select name="court_id" required><?php foreach($courts as $court): ?><option value="<?= (int)$court['court_id'] ?>" <?= (int)$court['court_id']===(int)$booking['court_id']?'selected':'' ?>><?= e($court['court_name']) ?></option><?php endforeach; ?></select></label><label>Date<input type="date" name="reservation_date" value="<?= e($booking['reservation_date']) ?>" min="<?= e(date('Y-m-d')) ?>" required></label><label>Time<select name="time_slot"><?php for($hour=8;$hour<24;$hour++): $slot=sprintf('%02d:00',$hour); ?><option value="<?= $slot ?>" <?= $booking['start_time']===$slot.':00'?'selected':'' ?>><?= e(date('g:i A',strtotime($slot))) ?></option><?php endfor; ?></select></label><label>Duration<select name="duration_hours"><?php for($duration=1;$duration<=16;$duration++): ?><option value="<?= $duration ?>" <?= $bookingDuration===$duration?'selected':'' ?>><?= $duration ?> <?= $duration===1?'hour':'hours' ?></option><?php endfor; ?></select></label><button class="btn btn-lime btn-small">Save</button></form></details><?php endif; ?>
 <?php if($booking['status']==='pending_payment' && $booking['payment_status']==='paid'): ?><form method="post"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="confirm"><input type="hidden" name="booking_id" value="<?= (int)$booking['booking_id'] ?>"><button class="link-button">Confirm</button></form><?php endif; ?>
 <?php if($booking['status']!=='cancelled'): ?><form method="post" data-confirm="Cancel this booking?"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="cancel"><input type="hidden" name="booking_id" value="<?= (int)$booking['booking_id'] ?>"><button class="link-button">Cancel</button></form><?php elseif(!in_array($booking['payment_status'],['paid','refunded'],true)): ?><form method="post" data-confirm="Delete this cancelled booking and its pending payment record?"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="booking_id" value="<?= (int)$booking['booking_id'] ?>"><button class="link-button">Delete</button></form><?php endif; ?></td></tr><?php endforeach; ?>
 <?php if(!$bookings): ?><tr><td colspan="7" class="empty-state">No bookings match your filters.</td></tr><?php endif; ?></tbody></table></div></div>
</section></div>
<?php require 'includes/footer.php'; ?>
