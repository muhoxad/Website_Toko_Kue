<?php
session_start();
$_SESSION = [];
session_destroy();
header("Location: ../pelanggan/masuk.php");
exit;
