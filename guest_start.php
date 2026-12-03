<?php
require_once 'includes/bootstrap.php';
if (logged_in()) {
    header('Location: index.php');
    exit;
}
session_regenerate_id(true);
unset($_SESSION['user_id'], $_SESSION['role'], $_SESSION['email']);
$_SESSION['guest_mode'] = true;
$_SESSION['full_name'] = $_SESSION['guest_name'] ?? 'Guest player';
header('Location: index.php');
exit;
