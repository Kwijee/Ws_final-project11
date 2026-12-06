<?php
require_once 'includes/bootstrap.php';
$pageTitle='Administrator sign in';
$error='';
$isAjax=strtolower($_SERVER['HTTP_X_REQUESTED_WITH']??'')==='xmlhttprequest';
if(admin_logged_in()){
 if($isAjax){ header('Content-Type: application/json; charset=utf-8'); echo json_encode(['redirect'=>'admin.php']); exit; }
 header('Location: admin.php'); exit;
}
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();
 $email=strtolower(trim($_POST['email']??''));
 $password=$_POST['password']??'';
 if(!filter_var($email,FILTER_VALIDATE_EMAIL) || !str_ends_with($email,'@admin.com')){
  $error='Enter a valid authorized @admin.com email address.';
 }else{
  $query=$pdo->prepare("SELECT user_id,full_name,email,password FROM users WHERE email=? AND role='admin' LIMIT 1");
  $query->execute([$email]);
  $admin=$query->fetch();
  if($admin && password_verify($password,$admin['password'])){
   session_regenerate_id(true);
   unset($_SESSION['user_id'],$_SESSION['role'],$_SESSION['guest_mode']);
   $_SESSION['admin_id']=(int)$admin['user_id'];
   $_SESSION['admin_name']=$admin['full_name'];
   $_SESSION['admin_email']=$admin['email'];
   if($isAjax){ header('Content-Type: application/json; charset=utf-8'); echo json_encode(['redirect'=>'admin.php']); exit; }
   header('Location: admin.php');
   exit;
  }
  $error='Administrator email or password is incorrect.';
 }
}
if($isAjax && $_SERVER['REQUEST_METHOD']==='POST'){
 http_response_code(422);
 header('Content-Type: application/json; charset=utf-8');
 echo json_encode(['error'=>$error]);
 exit;
}
require 'includes/header.php'; ?>
<aside class="auth-promo"><span class="eyebrow">PADDLEPLAY STAFF</span><h2>Make every<br><em>game count.</em></h2><p>Sign in to manage courts, events, reservations, and the player community.</p><a href="landing.php">← Back to PaddlePlay</a></aside>
<div class="auth-card"><a class="brand" href="landing.php"><span class="brand-mark">P</span><span>Paddle</span><strong>Play</strong></a><span class="eyebrow">STAFF ACCESS</span><h1>Administrator<br><em>sign in.</em></h1><p class="muted">Use your authorized PaddlePlay administrator account.</p><?php if($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?><form method="post" class="form-stack"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><label>Administrator email<span class="input-icon">✉<input type="email" name="email" required autocomplete="username" pattern=".+@admin\.com" placeholder="name@admin.com"></span></label><label>Password<span class="input-icon">🔒<input type="password" name="password" required autocomplete="current-password" placeholder="Your password"><button class="password-toggle" type="button" aria-label="Show password" data-password-toggle><svg class="password-eye" width="18" height="18" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="8" r="3"/></svg><svg class="password-eye-off" width="18" height="18" viewBox="0 0 24 24" aria-hidden="true"><path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8M9.9 5.2A10.7 10.7 0 0 1 12 5c5.5 0 9.8 4 11 7-.5 1.5-1.6 2.8-3.2 4M6.6 6.6C4.3 7.9 2.5 9.8 1 12c1 3.4 4.8 7 11 7 1.5 0 2.9-.3 4.1-.8"/></svg></button></span></label><button class="btn btn-lime btn-wide">Open Admin Area ↗</button></form><p class="auth-foot"><a href="login.php" data-auth-modal="login">Player sign in</a></p></div>
<?php require 'includes/footer.php'; ?>
