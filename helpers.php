<?php
declare(strict_types=1);

function h(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
function client_ip(): string { return $_SERVER['REMOTE_ADDR'] ?? 'unknown'; }

function start_secure_session(): void {
  if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');
    session_start();
  }
}

function csrf_token(): string {
  start_secure_session();
  if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
  return $_SESSION['csrf'];
}

function csrf_check(): void {
  start_secure_session();
  $t = $_POST['csrf'] ?? '';
  if (!$t || !hash_equals($_SESSION['csrf'] ?? '', $t)) {
    http_response_code(403);
    die('CSRF blocked.');
  }
}

function audit(PDO $pdo, string $action, ?string $details=null): void {
  start_secure_session();
  $user = $_SESSION['admin_user'] ?? null;
  $ip = client_ip();
  $pdo->prepare("INSERT INTO audit_log (admin_username, action, details, ip) VALUES (?,?,?,?)")
      ->execute([$user, $action, $details, $ip]);
}

function normalize_phone(string $phone): string {
  $p = preg_replace('/[^0-9+]/', '', $phone);
  return $p ?? '';
}

function json_days_to_array(?string $json): array {
  if (!$json) return [];
  $arr = json_decode($json, true);
  return is_array($arr) ? array_values(array_map('intval', $arr)) : [];
}

function day_of_week_int(string $dateYmd): int {
  // 0=Sun .. 6=Sat
  return (int)date('w', strtotime($dateYmd));
}

function mk_queue_no(int $n): string {
  return 'Q' . str_pad((string)$n, 3, '0', STR_PAD_LEFT);
}
