<?php
require "config.php";
csrf_check();

$ticket_id = (int)($_POST['ticket_id'] ?? 0);
$phone = normalize_phone(trim($_POST['phone'] ?? ""));
if(!$ticket_id || $phone==="") die("Invalid");

$appQ = $pdo->prepare("SELECT a.*, ts.day_date, ts.time_from FROM appointments a JOIN time_slots ts ON ts.id=a.slot_id WHERE a.id=? AND a.phone=? LIMIT 1");
$appQ->execute([$ticket_id, $phone]);
$app = $appQ->fetch();
if(!$app) die("No booking found for this phone + ticket.");

if($app['status']==='CANCELLED' || $app['status']==='DONE') die("This booking can't be cancelled.");

$otp = (string)random_int(100000, 999999);
$exp = (new DateTime('+10 minutes'))->format('Y-m-d H:i:s');

$pdo->prepare("UPDATE appointments SET otp_code=?, otp_expires_at=? WHERE id=?")->execute([$otp, $exp, $ticket_id]);

$msg = "OTP to cancel Ticket $ticket_id is: $otp (valid 10 min)";
$pdo->prepare("INSERT INTO sms_queue (phone, message) VALUES (?,?)")->execute([$phone, $msg]);

header("Location: cancel_confirm.php?ticket_id=".$ticket_id);
exit;
