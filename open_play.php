<?php
require_once 'includes/bootstrap.php'; require_app_access(); $pageTitle='Open play'; $error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf(); $sessionId=(int)($_POST['session_id']??0);
 $name=logged_in()?$_SESSION['full_name']:trim($_POST['player_name']??$_SESSION['guest_name']??'');
 $email=logged_in()?($_SESSION['email']??''):strtolower(trim($_POST['player_email']??$_SESSION['guest_email']??''));
 if($name==='' || !filter_var($email,FILTER_VALIDATE_EMAIL)) $error='Enter your name and a valid email address to join this session.';
 else{
  try{
   $pdo->beginTransaction();
   $lock=$pdo->prepare("SELECT * FROM open_play_sessions WHERE session_id=? AND status='open' FOR UPDATE");
   $lock->execute([$sessionId]); $session=$lock->fetch();
   if(!$session){ $error='This open-play session is no longer available.'; $pdo->rollBack(); }
   else{
    $count=$pdo->prepare('SELECT COUNT(*) FROM open_play_joins WHERE session_id=?'); $count->execute([$sessionId]);
    $exists=$pdo->prepare('SELECT join_id FROM open_play_joins WHERE session_id=? AND player_email=?'); $exists->execute([$sessionId,$email]);
    if($exists->fetch()){ $error='You are already registered for this session.'; $pdo->rollBack(); }
    elseif((int)$count->fetchColumn()>=(int)$session['capacity']){ $error='This open-play session is full.'; $pdo->rollBack(); }
    else{
     $insert=$pdo->prepare('INSERT INTO open_play_joins(session_id,user_id,player_name,player_email) VALUES(?,?,?,?)');
     $insert->execute([$sessionId,logged_in()?$_SESSION['user_id']:null,$name,$email]); $pdo->commit();
     if(!logged_in()){ $_SESSION['guest_name']=$name; $_SESSION['guest_email']=$email; $_SESSION['full_name']=$name; $_SESSION['email']=$email; }
     flash('You are on the list for open play!'); header('Location: open_play.php'); exit;
    }
   }
  }catch(Throwable $e){ if($pdo->inTransaction()) $pdo->rollBack(); throw $e; }
 }
}
$sessions=$pdo->query("SELECT s.*,c.court_name,(SELECT COUNT(*) FROM open_play_joins j WHERE j.session_id=s.session_id) AS joined FROM open_play_sessions s JOIN courts c ON c.court_id=s.court_id WHERE s.session_date>=CURDATE() AND s.status<>'cancelled' ORDER BY s.session_date,s.start_time")->fetchAll();
require 'includes/header.php'; ?>
<div class="app-layout"><section class="app-main"><div class="page-top"><div><span class="eyebrow">MEET YOUR NEXT MATCH</span><h1>Open <em>play.</em></h1><p class="muted">Drop in, meet local players, and get more games on your calendar.</p></div></div><nav class="event-tabs" aria-label="Events"><a href="tournaments.php">Events &amp; tournaments</a><a href="open_play.php" class="active">Community open play</a></nav>
<?php if($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
<div class="event-grid"><?php foreach($sessions as $session): $spots=max(0,(int)$session['capacity']-(int)$session['joined']); ?><article class="event-card"><div class="event-date"><strong><?= e(date('d',strtotime($session['session_date']))) ?></strong><span><?= e(date('M',strtotime($session['session_date']))) ?></span></div><div class="event-main"><span class="eyebrow">OPEN PLAY SESSION</span><h2><?= e($session['title']) ?></h2><p><?= e(date('l, F j',strtotime($session['session_date']))) ?> · <?= e(date('g:i A',strtotime($session['start_time']))) ?>–<?= e(date('g:i A',strtotime($session['end_time']))) ?></p><p><?= e($session['venue']) ?> · <?= e($session['court_name']) ?></p><div class="event-meta"><strong>$<?= e(number_format((float)$session['price'],2)) ?> <small>per player</small></strong><span class="spots-indicator"><?= $spots ?> player spots left</span></div><?php if($spots>0): ?><form method="post" class="event-join-form"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="session_id" value="<?= (int)$session['session_id'] ?>"><?php if(!logged_in()): ?><div class="guest-inline-fields"><input name="player_name" maxlength="100" placeholder="Your name" value="<?= e($_SESSION['guest_name']??'') ?>" required><input type="email" name="player_email" placeholder="Email address" value="<?= e($_SESSION['guest_email']??'') ?>" required></div><?php endif; ?><button class="btn btn-lime">Join session ↗</button></form><?php else: ?><span class="status cancelled">Session full</span><?php endif; ?></div></article><?php endforeach; ?><?php if(!$sessions): ?><div class="empty-card"><h2>No sessions scheduled yet</h2><p>Check back soon for upcoming open play.</p></div><?php endif; ?></div></section></div>
<?php require 'includes/app_nav.php'; require 'includes/footer.php'; ?>
