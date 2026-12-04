<?php
require_once 'includes/bootstrap.php'; require_admin(); $pageTitle='Payment management';
$validMethods=['online','cash'];
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf(); $action=$_POST['action']??''; $paymentId=(int)($_POST['payment_id']??0);
 try{
  if($action==='add'){
   $bookingId=(int)($_POST['booking_id']??0); $method=$_POST['method']??'';
   if(!$bookingId || !in_array($method,$validMethods,true)) throw new DomainException('Choose a booking and valid payment method.');
   $pdo->beginTransaction();
   $bookingQuery=$pdo->prepare("SELECT booking_id,booking_price,status FROM bookings WHERE booking_id=? FOR UPDATE"); $bookingQuery->execute([$bookingId]); $booking=$bookingQuery->fetch();
   if(!$booking || $booking['status']==='cancelled') throw new DomainException('Select an active booking.');
   $exists=$pdo->prepare('SELECT payment_id FROM payments WHERE booking_id=?'); $exists->execute([$bookingId]);
   if($exists->fetch()) throw new DomainException('A payment record already exists for this booking.');
   $insert=$pdo->prepare("INSERT INTO payments(booking_id,amount,method,status) VALUES(?,?,?,'pending')"); $insert->execute([$bookingId,$booking['booking_price'],$method]);
   $createdId=(int)$pdo->lastInsertId();
   $history=$pdo->prepare("INSERT INTO payment_status_history(payment_id,admin_id,previous_status,new_status,note) VALUES(?,?, 'pending','pending',?)");
   $history->execute([$createdId,$_SESSION['admin_id'],'Payment record created by administrator.']);
   $pdo->commit(); flash('Pending payment record added. It was not marked paid.');
  }elseif($action==='details'){
   $amount=filter_var($_POST['amount']??null,FILTER_VALIDATE_FLOAT); $method=$_POST['method']??'';
   if($amount===false || $amount<=0 || $amount>100000 || !in_array($method,$validMethods,true)) throw new DomainException('Enter a valid amount and payment method.');
   $update=$pdo->prepare("UPDATE payments SET amount=?,method=? WHERE payment_id=? AND status IN ('pending','failed')");
   $update->execute([$amount,$method,$paymentId]);
   if(!$update->rowCount()) throw new DomainException('Payment details can only be edited while payment is pending or failed.');
   flash('Payment details updated.');
  }elseif($action==='status'){
   $newStatus=$_POST['status']??''; $note=trim($_POST['note']??'');
   if(!in_array($newStatus,['pending','paid','failed','refunded'],true) || strlen($note)<5 || strlen($note)>255) throw new DomainException('Choose a payment status and provide an audit note (5–255 characters).');
   $pdo->beginTransaction();
   $query=$pdo->prepare('SELECT p.status,p.booking_id,b.court_id,b.reservation_date,b.start_time,b.end_time,b.status AS booking_status FROM payments p JOIN bookings b ON b.booking_id=p.booking_id WHERE p.payment_id=? FOR UPDATE');
   $query->execute([$paymentId]); $payment=$query->fetch();
   if(!$payment) throw new DomainException('Payment record not found.');
   $allowed=['pending'=>['paid','failed'],'failed'=>['pending'],'paid'=>['refunded'],'refunded'=>[]];
   if(!in_array($newStatus,$allowed[$payment['status']]??[],true)) throw new DomainException('That payment status transition is not allowed.');
   if($newStatus==='paid'){
    if($payment['booking_status']==='cancelled') throw new DomainException('A cancelled booking cannot be marked paid.');
    $courtLock=$pdo->prepare('SELECT court_id FROM courts WHERE court_id=? FOR UPDATE'); $courtLock->execute([$payment['court_id']]);
    $overlapEnd=$payment['end_time']==='00:00:00'?'24:00:00':$payment['end_time'];
    $overlap=$pdo->prepare("SELECT COUNT(*) FROM bookings WHERE court_id=? AND reservation_date=? AND booking_id<>? AND status='confirmed' AND start_time<? AND (end_time>? OR end_time='00:00:00')");
    $overlap->execute([$payment['court_id'],$payment['reservation_date'],$payment['booking_id'],$overlapEnd,$payment['start_time']]);
    if($overlap->fetchColumn()) throw new DomainException('Another confirmed booking now occupies this time slot.');
   }
   $update=$pdo->prepare("UPDATE payments SET status=?,paid_at=CASE WHEN ?='paid' THEN CURRENT_TIMESTAMP WHEN ?='refunded' THEN paid_at ELSE NULL END WHERE payment_id=?");
   $update->execute([$newStatus,$newStatus,$newStatus,$paymentId]);
   $history=$pdo->prepare('INSERT INTO payment_status_history(payment_id,admin_id,previous_status,new_status,note) VALUES(?,?,?,?,?)');
   $history->execute([$paymentId,$_SESSION['admin_id'],$payment['status'],$newStatus,$note]);
   if($newStatus==='paid'){
    $bookingUpdate=$pdo->prepare("UPDATE bookings SET status='confirmed' WHERE booking_id=?"); $bookingUpdate->execute([$payment['booking_id']]);
   }elseif($newStatus==='failed' || $newStatus==='refunded'){
    $bookingUpdate=$pdo->prepare("UPDATE bookings SET status='cancelled' WHERE booking_id=?"); $bookingUpdate->execute([$payment['booking_id']]);
   }elseif($newStatus==='pending'){
    $bookingUpdate=$pdo->prepare("UPDATE bookings SET status='pending_payment' WHERE booking_id=?"); $bookingUpdate->execute([$payment['booking_id']]);
   }
   $pdo->commit(); flash('Payment status updated and recorded in the audit history.');
  }elseif($action==='delete'){
   $delete=$pdo->prepare("DELETE FROM payments WHERE payment_id=? AND status IN ('pending','failed')"); $delete->execute([$paymentId]);
   if(!$delete->rowCount()) throw new DomainException('Paid or refunded payment records cannot be deleted.');
   flash('Pending payment record deleted.');
  }
 }catch(DomainException $e){
  if($pdo->inTransaction()) $pdo->rollBack();
  flash($e->getMessage(),'error');
 }catch(Throwable $e){
  if($pdo->inTransaction()) $pdo->rollBack();
  throw $e;
 }
 header('Location: admin_payments.php'); exit;
}
$availableBookings=$pdo->query("SELECT b.booking_id,b.booking_price,c.court_name,b.reservation_date,b.start_time FROM bookings b JOIN courts c ON c.court_id=b.court_id LEFT JOIN payments p ON p.booking_id=b.booking_id WHERE p.payment_id IS NULL AND b.status<>'cancelled' ORDER BY b.reservation_date,b.start_time")->fetchAll();
$payments=$pdo->query("SELECT p.*,b.reservation_date,b.start_time,b.status AS booking_status,c.court_name,COALESCE(u.full_name,b.guest_name,'Guest') AS customer_name,COALESCE(u.email,b.guest_email,'') AS customer_email FROM payments p JOIN bookings b ON b.booking_id=p.booking_id JOIN courts c ON c.court_id=b.court_id LEFT JOIN users u ON u.user_id=b.user_id ORDER BY p.created_at DESC LIMIT 300")->fetchAll();
$history=$pdo->query('SELECT h.*,p.booking_id,u.full_name AS admin_name FROM payment_status_history h JOIN payments p ON p.payment_id=h.payment_id LEFT JOIN users u ON u.user_id=h.admin_id ORDER BY h.created_at DESC LIMIT 30')->fetchAll();
require 'includes/header.php'; require 'includes/admin_nav.php'; ?>
<div class="app-layout"><section class="app-main admin-main"><div class="page-top"><div><span class="eyebrow">PAYMENT OVERSIGHT</span><h1>Payment <em>management.</em></h1><p class="muted">Payments remain pending until an administrator verifies settlement. Every status change is audited.</p></div></div>
<?php if($f=take_flash()): ?><div class="alert <?= e($f[1]) ?>"><?= e($f[0]) ?></div><?php endif; ?>
<?php if($availableBookings): ?><details class="admin-add-panel"><summary class="btn btn-lime">＋ Add payment record</summary><form method="post" class="admin-form-grid"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="add"><label>Booking<select name="booking_id" required><?php foreach($availableBookings as $booking): ?><option value="<?= (int)$booking['booking_id'] ?>">#<?= (int)$booking['booking_id'] ?> · <?= e($booking['court_name']) ?> · <?= e(date('M j, Y',strtotime($booking['reservation_date']))) ?> · $<?= e(number_format((float)$booking['booking_price'],2)) ?></option><?php endforeach; ?></select></label><label>Method<select name="method"><option value="cash">Pay at venue</option><option value="online">Online payment (coming soon)</option></select></label><button class="btn btn-lime">Create pending payment</button></form></details><?php endif; ?>
<div class="table-card"><div class="table-title"><h2>Payment records</h2><span><?= count($payments) ?> records</span></div><div class="table-scroll"><table><thead><tr><th>BOOKING / CUSTOMER</th><th>AMOUNT / METHOD</th><th>CREATED / PAID</th><th>PAYMENT STATUS</th><th>BOOKING STATUS</th><th>MANAGE</th></tr></thead><tbody>
<?php foreach($payments as $payment): ?><tr><td>#<?= (int)$payment['booking_id'] ?> · <?= e($payment['customer_name']) ?><small class="cell-sub"><?= e($payment['customer_email']) ?> · <?= e($payment['court_name']) ?></small></td><td>$<?= e(number_format((float)$payment['amount'],2)) ?> · <?= e($payment['method']==='online'?'Online payment (coming soon)':'Pay at venue') ?></td><td><?= e(date('M j, Y H:i',strtotime($payment['created_at']))) ?><small class="cell-sub"><?= $payment['paid_at']?e('Paid '.date('M j, Y H:i',strtotime($payment['paid_at']))):'Not paid' ?></small></td><td><span class="status <?= e($payment['status']) ?>"><?= e(ucfirst($payment['status'])) ?></span></td><td><?= e(ucwords(str_replace('_',' ',$payment['booking_status']))) ?></td><td class="admin-row-actions">
<?php if(in_array($payment['status'],['pending','failed'],true)): ?><details><summary class="link-button">Edit</summary><form method="post" class="admin-edit-form"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="details"><input type="hidden" name="payment_id" value="<?= (int)$payment['payment_id'] ?>"><label>Amount<input type="number" name="amount" min="0.01" max="100000" step="0.01" value="<?= e($payment['amount']) ?>" required></label><label>Method<select name="method"><?php foreach($validMethods as $method): ?><option value="<?= e($method) ?>" <?= $payment['method']===$method?'selected':'' ?>><?= $method==='online'?'Online payment (coming soon)':'Pay at venue' ?></option><?php endforeach; ?></select></label><button class="btn btn-lime btn-small">Save</button></form></details><?php endif; ?>
<details><summary class="link-button">Status</summary><form method="post" class="admin-edit-form"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="status"><input type="hidden" name="payment_id" value="<?= (int)$payment['payment_id'] ?>"><label>New status<select name="status" required><?php foreach(['pending','paid','failed','refunded'] as $status): if($status===$payment['status']) continue; ?><option value="<?= e($status) ?>"><?= e(ucfirst($status)) ?></option><?php endforeach; ?></select></label><label>Verification / reason<input name="note" minlength="5" maxlength="255" required placeholder="Required audit note"></label><button class="btn btn-dark btn-small">Record change</button></form></details>
<?php if(in_array($payment['status'],['pending','failed'],true)): ?><form method="post" data-confirm="Delete this unpaid payment record?"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="payment_id" value="<?= (int)$payment['payment_id'] ?>"><button class="link-button">Delete</button></form><?php endif; ?></td></tr><?php endforeach; ?>
<?php if(!$payments): ?><tr><td colspan="6" class="empty-state">No payments have been recorded yet.</td></tr><?php endif; ?></tbody></table></div></div>
<div class="table-card"><div class="table-title"><h2>Payment status audit</h2><span>Latest 30 updates</span></div><div class="table-scroll"><table><thead><tr><th>BOOKING</th><th>ADMIN</th><th>CHANGE</th><th>NOTE</th><th>DATE</th></tr></thead><tbody><?php foreach($history as $entry): ?><tr><td>#<?= (int)$entry['booking_id'] ?></td><td><?= e($entry['admin_name']??'Administrator removed') ?></td><td><?= e(ucfirst($entry['previous_status'])) ?> → <?= e(ucfirst($entry['new_status'])) ?></td><td><?= e($entry['note']) ?></td><td><?= e(date('M j, Y H:i',strtotime($entry['created_at']))) ?></td></tr><?php endforeach; ?><?php if(!$history): ?><tr><td colspan="5" class="empty-state">Payment status changes will appear here.</td></tr><?php endif; ?></tbody></table></div></div>
</section></div>
<?php require 'includes/footer.php'; ?>
