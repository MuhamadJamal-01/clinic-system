<?php
require "config.php";
csrf_check();

$ticket_id = (int)($_POST['ticket_id'] ?? 0);
$otp = trim($_POST['otp'] ?? "");
if(!$ticket_id || $otp==="") die("Invalid");

$pdo->beginTransaction();
$q = $pdo->prepare("SELECT * FROM appointments WHERE id=? FOR UPDATE");
$q->execute([$ticket_id]);
$app = $q->fetch();
if(!$app){ $pdo->rollBack(); die("Not found"); }

if($app['status']==='CANCELLED' || $app['status']==='DONE'){ $pdo->rollBack(); die("Cannot cancel."); }

$exp = $app['otp_expires_at'];
if(!$app['otp_code'] || $otp !== $app['otp_code'] || !$exp || strtotime($exp) < time()){
  $pdo->rollBack();
  die("OTP invalid or expired.");
}

$slot_id = (int)$app['slot_id'];
$pdo->prepare("UPDATE appointments SET status='CANCELLED', otp_code=NULL, otp_expires_at=NULL WHERE id=?")->execute([$ticket_id]);
$pdo->prepare("UPDATE time_slots SET is_available=1 WHERE id=?")->execute([$slot_id]);

$pdo->commit();
header("Location: track.php");
exit;
