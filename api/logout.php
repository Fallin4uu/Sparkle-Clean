<?php
require '../includes/app.php';
$_SESSION = [];
session_destroy();
redirect('../index.php');
