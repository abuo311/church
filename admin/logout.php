<?php
require __DIR__ . '/../includes/bootstrap.php';
$_SESSION = []; session_destroy();
redirect(BASE . '/admin/login.php');
