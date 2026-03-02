<?php
// LOCAL: http://localhost/clinic/sms_sender.php
// PRODUCTION: run via cron (CLI), and protect/remove this file.
require "config.php";
require_once __DIR__ . "/sms_provider.php";

$limit = 10;
$stmt = $pdo->prepare("SELECT * FROM sms_queue WHERE status='PENDING' ORDER BY created_at ASC LIMIT ?");
$stmt->bindValue(1, $limit, PDO::PARAM_INT);
$stmt->execute();
$items = $stmt->fetchAll();

$sent=0; $failed=0;
foreach($items as $it){
  $res = sms_send($it['phone'], $it['message']);
  if($res['ok']){
    $pdo->prepare("UPDATE sms_queue SET status='SENT', provider_response=?, sent_at=NOW() WHERE id=?")
        ->execute([substr((string)$res['response'],0,255),(int)$it['id']]);
    $sent++;
  } else {
    $pdo->prepare("UPDATE sms_queue SET status='FAILED', provider_response=? WHERE id=?")
        ->execute([substr((string)$res['response'],0,255),(int)$it['id']]);
    $failed++;
  }
}
echo "Done. Sent=$sent Failed=$failed";
