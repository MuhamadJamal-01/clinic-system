<?php
require "config.php";
csrf_check();

$ticket_id = (int)($_POST['ticket_id'] ?? 0);
if(!$ticket_id) die("Invalid");

$st = $pdo->prepare("SELECT * FROM appointments WHERE id=? LIMIT 1");
$st->execute([$ticket_id]);
$app = $st->fetch();
if(!$app) die("Not found");

if($app['status'] === 'CANCELLED' || $app['status'] === 'DONE') {
  header("Location: track.php");
  exit;
}

$pdo->prepare("UPDATE appointments SET checked_in=1, status='CHECKED_IN' WHERE id=?")->execute([$ticket_id]);

header("Location: track.php");
exit;
