<?php
require_once __DIR__ . '/../library/Session.php';
Session::start();
Session::destroy();

header("Location: " . $BASE_URL . "main.php?page=home");
exit();