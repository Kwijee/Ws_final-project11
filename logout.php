<?php
require_once 'includes/bootstrap.php';
$destination=admin_logged_in()?'admin_login.php':'landing.php';
$_SESSION=[];
if(ini_get('session.use_cookies')){
 $params=session_get_cookie_params();
 setcookie(session_name(),'',time()-42000,$params['path'],$params['domain'],$params['secure'],$params['httponly']);
}
session_destroy();
header('Location: '.$destination);
exit;