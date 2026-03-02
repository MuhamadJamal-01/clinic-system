<?php
require_once __DIR__ . "/../config.php";
start_secure_session();

if (!isset($_SESSION["admin_id"])) { header("Location: login.php"); exit; }
if (empty($_SESSION['regen'])) { session_regenerate_id(true); $_SESSION['regen'] = 1; }

function require_role(array $roles): void {
  $r = $_SESSION['admin_role'] ?? '';
  if (!in_array($r, $roles, true)) {
    http_response_code(403);
    die("Forbidden (role).");
  }
}
