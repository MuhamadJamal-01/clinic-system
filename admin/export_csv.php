<?php
require "auth.php";

$doctor_id = (int)($_GET["doctor_id"] ?? 0);
$day_date  = $_GET["day_date"] ?? "";
$status    = $_GET["status"] ?? "";

$role = $_SESSION['admin_role'] ?? '';
$myDoctor = (int)($_SESSION['admin_doctor_id'] ?? 0);
if($role==='DOCTOR'){ $doctor_id=$myDoctor; }

$sql = "SELECT a.id, a.queue_no, d.name doctor, ts.day_date, ts.time_from, ts.time_to, a.patient_name, a.phone, a.status, a.created_at
        FROM appointments a
        JOIN doctors d ON d.id=a.doctor_id
        JOIN time_slots ts ON ts.id=a.slot_id
        WHERE 1=1";
$params = [];
if($doctor_id){ $sql.=" AND a.doctor_id=?"; $params[]=$doctor_id; }
if($day_date){ $sql.=" AND ts.day_date=?"; $params[]=$day_date; }
if($status && in_array($status, ["PENDING","APPROVED","CHECKED_IN","DONE","CANCELLED"], true)){ $sql.=" AND a.status=?"; $params[]=$status; }
$sql .= " ORDER BY ts.day_date DESC, ts.time_from ASC";

$st = $pdo->prepare($sql);
$st->execute($params);
$rows = $st->fetchAll();

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="appointments.csv"');

$out = fopen('php://output', 'w');
fputcsv($out, ["Ticket","Queue","Doctor","Date","From","To","Patient","Phone","Status","Created"]);
foreach($rows as $r){
  fputcsv($out, [$r['id'],$r['queue_no'],$r['doctor'],$r['day_date'],substr($r['time_from'],0,5),substr($r['time_to'],0,5),$r['patient_name'],$r['phone'],$r['status'],$r['created_at']]);
}
fclose($out);
exit;
