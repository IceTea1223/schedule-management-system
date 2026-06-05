<?php
require_once '../config/Auth.php';
$auth = new Auth();
$auth->logout();
header('Location: login.php');
exit();
?>