<?php require_once 'includes/bootstrap.php'; require_login(); $pageTitle='Book a court'; $error=''; $courts=$pdo->query("SELECT * FROM courts WHERE status='available' ORDER BY court_id")->fetchAll();
if($_SERVER['REQUEST_METHOD']==='POST'){ verify_csrf(); $court=(int)($_POST['court_id']??0); $date=$_POST['reservation_date']??''; $start=$_POST['start_time']??''; $end=$_POST['end_time']??'';
 if(!$court || !preg_match('/^\d{4}-\d{2}-\d{2}$/',$date) || $date<date('Y-m-d') || !preg_match('/^(0[8-9]|1[0-9]|20):00$/',$start) || !preg_match('/^(0[9]|1[0-9]|20):00$/',$end) || $end<=$start) $error='Please choose a valid court, date, and time range (8:00 AM–8:00 PM).';
 else { $s=$pdo->prepare("SELECT COUNT(*) FROM reservations WHERE court_id=? AND reservation_date=? AND status='confirmed' AND start_time < ? AND end_time > ?"); $s->execute([$court,$date,$end,$start]); if($s->fetchColumn()) $error='That time overlaps an existing reservation. Please choose another slot.'; else { $s=$pdo->prepare("INSERT INTO reservations(user_id,court_id,reservation_date,start_time,end_time,status) VALUES(?,?,?,?,?,'confirmed')"); $s->execute([$_SESSION['user_id'],$court,$date,$start,$end]); flash('Court reserved successfully!'); header('Location: reservations.php'); exit; } }
} require 'includes/header.php'; ?>
<div class="app-layout"><aside class="sidebar"><span class="side-label">MENU</span><a class="side-link" href="dashboard.php">▦ <span>Overview</span></a><a class="side-link active" href="book.php">＋ <span>Book a court</span></a><a class="side-link" href="reservations.php">▤ <span>My reservations</span></a><div class="side-bottom"><span class="mini-avatar"><?= e(strtoupper(substr($_SESSION['full_name'],0,1))) ?></span><div><strong><?= e($_SESSION['full_name']) ?></strong><small>Player account</small></div></div></aside>
<section class="app-main booking-main">
 <div class="booking-heading"><div><span class="eyebrow">MAKE ROOM FOR A GOOD GAME</span><h1>Book your <em>court.</em></h1><p class="muted">Pick your place and time. We’ll take care of the details.</p></div><div class="booking-steps"><span class="booking-step-current">01</span><span>Choose your session</span><i></i><span>02</span><span>Confirm</span></div></div>
 <?php if($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
 <div class="booking-layout">
  <form method="post" class="booking-form-card" id="booking-form">
   <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
   <div class="booking-form-title"><span>01</span><div><h2>Plan your session</h2><p>All courts are booked by the hour.</p></div></div>
   <?php if(!$courts): ?><div class="booking-unavailable"><strong>No courts are available right now.</strong><span>Please check back later or contact the facility.</span></div><?php else: ?>
   <label class="booking-field">Choose a court<select id="booking-court" name="court_id" required><?php foreach($courts as $c): ?><option value="<?= (int)$c['court_id'] ?>"><?= e($c['court_name']) ?></option><?php endforeach; ?></select></label>
   <label class="booking-field">Choose a date<input id="booking-date" type="date" name="reservation_date" min="<?= date('Y-m-d') ?>" required></label>
   <div class="booking-time-fields"><label class="booking-field">Start time<select id="booking-start" name="start_time"><?php for($h=8;$h<20;$h++): $t=sprintf('%02d:00',$h); ?><option value="<?= $t ?>"><?= date('g:i A',strtotime($t)) ?></option><?php endfor; ?></select></label><label class="booking-field">End time<select id="booking-end" name="end_time"><?php for($h=9;$h<=20;$h++): $t=sprintf('%02d:00',$h); ?><option value="<?= $t ?>"><?= date('g:i A',strtotime($t)) ?></option><?php endfor; ?></select></label></div>
   <div class="booking-form-note"><span>ⓘ</span><p>Need to change your plans? You can edit or cancel your reservation later.</p></div>
   <button class="btn btn-lime booking-submit">Confirm reservation <span>↗</span></button>
   <?php endif; ?>
  </form>
  <aside class="booking-preview">
   <div class="booking-art" role="img" aria-label="Illustrated pickleball court"><div class="booking-art-lines"></div><div class="booking-art-net"></div><div class="booking-art-paddle"></div><div class="booking-art-ball"></div><span class="booking-art-badge"><i></i> READY TO PLAY</span></div>
   <div class="booking-preview-content"><div class="booking-preview-title"><div><span class="eyebrow">YOUR SESSION</span><h2>Looking good.</h2></div><span class="preview-check">✓</span></div>
    <div class="booking-summary"><div><span>COURT</span><strong id="summary-court"><?= $courts ? e($courts[0]['court_name']) : 'No court selected' ?></strong></div><div><span>DATE</span><strong id="summary-date">Choose a date</strong></div><div><span>START</span><strong id="summary-start"><?= date('g:i A',strtotime('08:00')) ?></strong></div><div><span>FINISH</span><strong id="summary-end"><?= date('g:i A',strtotime('09:00')) ?></strong></div></div>
    <div class="booking-duration"><span>SESSION LENGTH</span><strong id="summary-duration">1 hour</strong></div>
    <p class="booking-preview-foot">Bring your paddle, water, and best game. Your court is waiting.</p>
   </div>
  </aside>
 </div>
</section></div>
<?php require 'includes/footer.php'; ?>
