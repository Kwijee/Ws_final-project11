<?php
require_once 'includes/bootstrap.php'; require_app_access(); $pageTitle='Tournaments'; $error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf(); $tournamentId=(int)($_POST['tournament_id']??0);
 $name=logged_in()?$_SESSION['full_name']:trim($_POST['player_name']??$_SESSION['guest_name']??'');
 $email=logged_in()?($_SESSION['email']??''):strtolower(trim($_POST['player_email']??$_SESSION['guest_email']??''));
 if($name==='' || !filter_var($email,FILTER_VALIDATE_EMAIL)) $error='Enter your name and a valid email address to register.';
 else{
  try{
   $pdo->beginTransaction();
   $check=$pdo->prepare("SELECT registration_status FROM tournaments WHERE tournament_id=? AND registration_status='open' AND tournament_date>=CURDATE() FOR UPDATE");
   $check->execute([$tournamentId]); $event=$check->fetch();
   if(!$event){ $error='Registration for this tournament is closed.'; $pdo->rollBack(); }
   else{
    $existing=$pdo->prepare('SELECT registration_id FROM tournament_registrations WHERE tournament_id=? AND player_email=?'); $existing->execute([$tournamentId,$email]);
    if($existing->fetch()){ $error='You are already registered for this tournament.'; $pdo->rollBack(); }
    else{
     $insert=$pdo->prepare('INSERT INTO tournament_registrations(tournament_id,user_id,player_name,player_email) VALUES(?,?,?,?)');
     $insert->execute([$tournamentId,logged_in()?$_SESSION['user_id']:null,$name,$email]); $pdo->commit();
     if(!logged_in()){ $_SESSION['guest_name']=$name; $_SESSION['guest_email']=$email; $_SESSION['full_name']=$name; $_SESSION['email']=$email; }
     flash('Tournament registration confirmed. Good luck!'); header('Location: tournaments.php'); exit;
    }
   }
  }catch(Throwable $e){ if($pdo->inTransaction()) $pdo->rollBack(); throw $e; }
 }
}
$events=$pdo->query("SELECT t.*,(SELECT COUNT(*) FROM tournament_registrations r WHERE r.tournament_id=t.tournament_id) AS registrants FROM tournaments t WHERE t.tournament_date>=CURDATE() ORDER BY t.tournament_date,t.start_time")->fetchAll();
require 'includes/header.php'; ?>
<div class="app-layout"><section class="app-main"><div class="page-top"><div><span class="eyebrow">PLAY · COMPETE · CONNECT</span><h1>Events &amp; <em>tournaments.</em></h1><p class="muted">Find friendly matches, community events, and your next tournament.</p></div></div><nav class="event-tabs" aria-label="Event categories"><a class="active" href="tournaments.php">Events &amp; tournaments</a><a href="open_play.php">Community open play</a></nav>
<?php if($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
<div class="event-grid tournament-grid"><?php foreach($events as $event): ?><article class="tournament-card"><div class="tournament-art"><span>🏆</span><small><?= e(date('M j',strtotime($event['tournament_date']))) ?></small></div><div class="event-main"><span class="status <?= e($event['registration_status']) ?>"><?= e(ucfirst($event['registration_status'])) ?></span><h2><?= e($event['name']) ?></h2><p><?= e(date('l, F j, Y',strtotime($event['tournament_date']))) ?> · <?= e(date('g:i A',strtotime($event['start_time']))) ?>–<?= e(date('g:i A',strtotime($event['end_time']))) ?></p><p><?= e($event['venue']) ?></p><p class="tournament-description"><?= e($event['description']) ?></p><div class="event-meta"><span><?= (int)$event['registrants'] ?> registered</span></div><?php if($event['registration_status']==='open'): ?><form method="post" class="event-join-form"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="tournament_id" value="<?= (int)$event['tournament_id'] ?>"><?php if(!logged_in()): ?><div class="guest-inline-fields"><input name="player_name" maxlength="100" placeholder="Your name" value="<?= e($_SESSION['guest_name']??'') ?>" required><input type="email" name="player_email" placeholder="Email address" value="<?= e($_SESSION['guest_email']??'') ?>" required></div><?php endif; ?><button class="btn btn-lime">Register now ↗</button></form><?php else: ?><span class="status cancelled">Registration closed</span><?php endif; ?></div></article><?php endforeach; ?><?php if(!$events): ?><div class="empty-card"><h2>No tournaments listed yet</h2><p>Check back for the next PaddlePlay event.</p></div><?php endif; ?></div></section></div>
<?php require 'includes/app_nav.php'; require 'includes/footer.php'; ?>
