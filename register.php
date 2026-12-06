<?php
require_once 'includes/bootstrap.php';
$pageTitle='Create account';
$error='';
$isAjax=strtolower($_SERVER['HTTP_X_REQUESTED_WITH']??'')==='xmlhttprequest';
if (logged_in() && ($_SESSION['role']??'')!=='admin') {
 if($isAjax){ header('Content-Type: application/json; charset=utf-8'); echo json_encode(['redirect'=>'index.php']); exit; }
 header('Location: index.php'); exit;
}
if ($_SERVER['REQUEST_METHOD']==='POST') {
 verify_csrf();
 $name=trim($_POST['full_name']??'');
 $email=strtolower(trim($_POST['email']??''));
 $pass=$_POST['password']??'';
 $confirm=$_POST['confirm_password']??'';
 if ($name==='' || !filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($pass)<8) {
  $error='Enter your name, a valid email, and a password of at least 8 characters.';
 }elseif ($pass!==$confirm) {
  $error='Your passwords do not match.';
 }else{
  $s=$pdo->prepare('SELECT user_id FROM users WHERE email=?');
  $s->execute([$email]);
  if($s->fetch()){
   $error='That email is already registered.';
  }else{
   $s=$pdo->prepare('INSERT INTO users(full_name,email,password) VALUES(?,?,?)');
   $s->execute([$name,$email,password_hash($pass,PASSWORD_DEFAULT)]);
   $userId=(int)$pdo->lastInsertId();
   session_regenerate_id(true);
   $_SESSION['user_id']=$userId;
   $_SESSION['full_name']=$name;
   $_SESSION['email']=$email;
   $_SESSION['role']='player';
   unset($_SESSION['guest_mode'],$_SESSION['guest_email'],$_SESSION['guest_name'],$_SESSION['admin_id']);
   if($isAjax){ header('Content-Type: application/json; charset=utf-8'); echo json_encode(['redirect'=>'index.php']); exit; }
   header('Location: index.php'); exit;
  }
 }
}
if($isAjax && $_SERVER['REQUEST_METHOD']==='POST'){
 http_response_code(422);
 header('Content-Type: application/json; charset=utf-8');
 echo json_encode(['error'=>$error]);
 exit;
}
require 'includes/header.php'; ?>
<section class="auth-promo" aria-label="Join the PaddlePlay community">
 <a class="brand" href="landing.php"><span class="brand-mark">P</span><span>Paddle</span><strong>Play</strong></a>
 <span class="eyebrow">YOUR NEXT GAME STARTS HERE</span>
 <h2>Find your court.<br>Find your people.</h2>
 <p>Create an account to reserve courts, manage bookings, and keep up with local events.</p>
</section>
<div class="auth-card"><a class="brand" href="landing.php"><span class="brand-mark">P</span><span>Paddle</span><strong>Play</strong></a><span class="eyebrow">JOIN THE GAME</span><h1>Create your<br><em>player account.</em></h1><p class="muted">A few details and you’re ready to book.</p><?php if($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
<form method="post" class="form-stack"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><label>Full name<span class="input-icon">👤<input name="full_name" required maxlength="100" autocomplete="name" placeholder="Your full name"></span></label><label>Email address<span class="input-icon">✉<input type="email" name="email" required autocomplete="email" placeholder="you@example.com"></span></label><label>Password<span class="input-icon">🔒<input type="password" name="password" required minlength="8" autocomplete="new-password" placeholder="At least 8 characters"><button class="password-toggle" type="button" aria-label="Show password" data-password-toggle><svg class="password-eye" width="18" height="18" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg><svg class="password-eye-off" width="18" height="18" viewBox="0 0 24 24" aria-hidden="true"><path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8M9.9 5.2A10.7 10.7 0 0 1 12 5c5.5 0 9.8 4 11 7-.5 1.5-1.6 2.8-3.2 4M6.6 6.6C4.3 7.9 2.5 9.8 1 12c1 3.4 4.8 7 11 7 1.5 0 2.9-.3 4.1-.8"/></svg></button></span></label><label>Confirm password<span class="input-icon">🔒<input type="password" name="confirm_password" required minlength="8" autocomplete="new-password" placeholder="Repeat your password"><button class="password-toggle" type="button" aria-label="Show password" data-password-toggle><svg class="password-eye" width="18" height="18" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg><svg class="password-eye-off" width="18" height="18" viewBox="0 0 24 24" aria-hidden="true"><path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8M9.9 5.2A10.7 10.7 0 0 1 12 5c5.5 0 9.8 4 11 7-.5 1.5-1.6 2.8-3.2 4M6.6 6.6C4.3 7.9 2.5 9.8 1 12c1.5 3.4 4.8 7 11 7 1.5 0 2.9-.3 4.1-.8"/></svg></button></span></label><button class="btn btn-lime btn-wide">Create account ↗</button></form><p class="auth-foot">Already have an account? <a href="login.php" data-auth-modal="login">Sign in</a></p></div>
<?php require 'includes/footer.php'; ?>
