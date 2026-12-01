<?php
require_once 'includes/bootstrap.php'; require_login(); $pageTitle='My reservations';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    verify_csrf();
    $id=(int)($_POST['reservation_id']??0);
    $action=$_POST['action']??'';
    if ($action==='delete') {
        $s=$pdo->prepare("DELETE FROM reservations WHERE reservation_id=? AND user_id=? AND status='cancelled'");
        $s->execute([$id,$_SESSION['user_id']]);
        flash($s->rowCount()?'Cancelled reservation deleted.':'Only your cancelled reservations can be deleted.',$s->rowCount()?'success':'error');
    } else {
        $s=$pdo->prepare("UPDATE reservations SET status='cancelled' WHERE reservation_id=? AND user_id=? AND status='confirmed' AND reservation_date>=CURDATE()");
        $s->execute([$id,$_SESSION['user_id']]);
        flash($s->rowCount()?'Reservation cancelled.':'Reservation could not be cancelled.',$s->rowCount()?'success':'error');
    }
    header('Location: reservations.php'); exit;
}
$s=$pdo->prepare('SELECT r.*,c.court_name FROM reservations r JOIN courts c ON c.court_id=r.court_id WHERE r.user_id=? ORDER BY r.reservation_date DESC,r.start_time DESC');
$s->execute([$_SESSION['user_id']]); $rows=$s->fetchAll();
$next=$pdo->prepare("SELECT r.*,c.court_name FROM reservations r JOIN courts c ON c.court_id=r.court_id WHERE r.user_id=? AND r.status='confirmed' AND r.reservation_date>=CURDATE() ORDER BY r.reservation_date,r.start_time LIMIT 1");
$next->execute([$_SESSION['user_id']]); $nextBooking=$next->fetch();
require 'includes/header.php'; ?>
<div class="app-layout"><aside class="sidebar"><span class="side-label">MENU</span><a class="side-link" href="dashboard.php">▦ <span>Overview</span></a><a class="side-link" href="book.php">＋ <span>Book a court</span></a><a class="side-link active" href="reservations.php">▤ <span>My reservations</span></a><div class="side-bottom"><span class="mini-avatar"><?= e(strtoupper(substr($_SESSION['full_name'],0,1))) ?></span><div><strong><?= e($_SESSION['full_name']) ?></strong><small>Player account</small></div></div></aside>
<section class="app-main"><div class="page-top"><div><span class="eyebrow">YOUR PLAY SCHEDULE</span><h1>My <em>reservations.</em></h1><p class="muted">View, reschedule, cancel, or remove your bookings.</p></div><a class="btn btn-lime" href="book.php">＋ New booking</a></div>
<?php if($nextBooking): ?><section class="next-booking"><div class="next-booking-icon">✦</div><div class="next-booking-copy"><span class="eyebrow">UP NEXT</span><h2><?= e($nextBooking['court_name']) ?> <span>·</span> <?= e(date('D, M j',strtotime($nextBooking['reservation_date']))) ?></h2><p><?= e(date('g:i A',strtotime($nextBooking['start_time']))) ?> – <?= e(date('g:i A',strtotime($nextBooking['end_time']))) ?> <span class="next-booking-dot"></span> Confirmed</p></div><a class="next-booking-action" href="edit_reservation.php?id=<?= (int)$nextBooking['reservation_id'] ?>">Manage booking <span>↗</span></a></section><?php else: ?><section class="next-booking next-booking-empty"><div class="next-booking-icon">＋</div><div class="next-booking-copy"><span class="eyebrow">YOUR NEXT GAME STARTS HERE</span><h2>Ready to get back on court?</h2><p>Choose a court and find a time that works for you.</p></div><a class="next-booking-action" href="book.php">Find a court <span>↗</span></a></section><?php endif; ?>
<div class="table-card"><div class="table-title"><h2>Booking history</h2><span><?= count($rows) ?> total</span></div><div class="table-scroll"><table><thead><tr><th>COURT</th><th>DATE</th><th>TIME</th><th>STATUS</th><th>ACTIONS</th></tr></thead><tbody>
<?php foreach($rows as $r): ?><tr><td><strong><?= e($r['court_name']) ?></strong></td><td><?= e(date('M j, Y',strtotime($r['reservation_date']))) ?></td><td><?= e(date('g:i A',strtotime($r['start_time']))) ?> – <?= e(date('g:i A',strtotime($r['end_time']))) ?></td><td><span class="status <?= e($r['status']) ?>"><?= e(ucfirst($r['status'])) ?></span></td><td>
<?php if($r['status']==='confirmed' && $r['reservation_date']>=date('Y-m-d')): ?><a class="link-button" href="edit_reservation.php?id=<?= (int)$r['reservation_id'] ?>">Edit</a>
<form method="post" class="inline-action" data-confirm="Cancel this reservation?"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="reservation_id" value="<?= (int)$r['reservation_id'] ?>"><input type="hidden" name="action" value="cancel"><button class="link-button">Cancel</button></form>
<?php elseif($r['status']==='cancelled'): ?><form method="post" data-confirm="Permanently delete this cancelled reservation?"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="reservation_id" value="<?= (int)$r['reservation_id'] ?>"><input type="hidden" name="action" value="delete"><button class="link-button">Delete</button></form><?php else: ?>—<?php endif; ?></td></tr><?php endforeach; ?>
<?php if(!$rows): ?><tr><td colspan="5" class="empty-state">No reservations yet. Your next game starts with a booking.</td></tr><?php endif; ?>
</tbody></table></div></div></section></div>
<?php require 'includes/footer.php'; ?>
