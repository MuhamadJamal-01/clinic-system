<?php
require "auth.php";
csrf_check();

$id = (int)($_POST["id"] ?? 0);
$do = $_POST["do"] ?? "";
if(!$id || !in_array($do, ["approve","cancel","done"], true)) die("Invalid");

$pdo->beginTransaction();
$q = $pdo->prepare("SELECT slot_id, status FROM appointments WHERE id=? FOR UPDATE");
$q->execute([$id]);
$app = $q->fetch();
if(!$app){ $pdo->rollBack(); die("Not found"); }

$slot_id = (int)$app['slot_id'];

if($do==="approve"){
  $pdo->prepare("UPDATE appointments SET status='APPROVED' WHERE id=?")->execute([$id]);
  audit($pdo,"APPROVE","id=$id");
}
if($do==="done"){
  $pdo->prepare("UPDATE appointments SET status='DONE' WHERE id=?")->execute([$id]);
  audit($pdo,"DONE","id=$id");
}
if($do==="cancel"){
  $pdo->prepare("UPDATE appointments SET status='CANCELLED' WHERE id=?")->execute([$id]);
  $pdo->prepare("UPDATE time_slots SET is_available=1 WHERE id=?")->execute([$slot_id]);
  audit($pdo,"CANCEL","id=$id");
}
$pdo->commit();

header("Location: appointments.php");
exit;
