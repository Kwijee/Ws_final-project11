<?php
require_once 'includes/bootstrap.php';
$pageTitle='Administrator sign in';
$error='';
if(admin_logged_in()){ header('Location: admin.php'); exit; }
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
   header('Location: admin.php');
   exit;
  }
  $error='Administrator email or password is incorrect.';
 }
}
require 'includes/header.php'; ?>
<div class="auth-card"><a class="brand" href="landing.php"><span class="brand-mark">P</span><span>Paddle</span><strong>Play</strong></a><span class="eyebrow">STAFF ACCESS</span><h1>Administrator<br><em>sign in.</em></h1><p class="muted">Use your authorized PaddlePlay administrator account.</p><?php if($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?><form method="post" class="form-stack"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><label>Administrator email<span class="input-icon">✉<input type="email" name="email" required autocomplete="username" pattern=".+@admin\.com" placeholder="name@admin.com"></span></label><label>Password<span class="input-icon">🔒<input type="password" name="password" required autocomplete="current-password" placeholder="Your password"><button class="password-toggle" type="button" aria-label="Show password" data-password-toggle>◉</button></span></label><button class="btn btn-lime btn-wide">Open Admin Area ↗</button></form><p class="auth-foot"><a href="login.php">Player sign in</a></p></div>
<?php require 'includes/footer.php'; ?>
