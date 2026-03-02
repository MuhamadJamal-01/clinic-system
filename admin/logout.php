<?php
require "auth.php";
audit($pdo, "LOGOUT", null);
session_destroy();
header("Location: login.php");
exit;
