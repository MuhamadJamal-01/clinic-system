<?php
declare(strict_types=1);
require_once __DIR__ . '/helpers.php';

$host = "localhost";
$db   = "clinic_queue";
$user = "root";
$pass = "";

try {
  $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
  ]);
} catch (PDOException $e) {
  die("DB Error: " . $e->getMessage());
}

define('APP_NAME', 'Clinic Queue System');
