<?php
require "config.php";
require "layout.php";
require_once __DIR__ . "/sms_provider.php";

csrf_check();

$doctor_id    = (int)($_POST['doctor_id'] ?? 0);
$slot_id      = (int)($_POST['slot_id'] ?? 0);
$patient_name = trim($_POST['patient_name'] ?? "");
$phone        = normalize_phone(trim($_POST['phone'] ?? ""));

if (!$doctor_id || !$slot_id || $patient_name === "" || $phone === "") die("Invalid input");

try {
  $pdo->beginTransaction();

  // lock slot
  $slotQ = $pdo->prepare("SELECT ts.*, d.name doctor_name FROM time_slots ts JOIN doctors d ON d.id=ts.doctor_id WHERE ts.id=? AND ts.doctor_id=? FOR UPDATE");
  $slotQ->execute([$slot_id, $doctor_id]);
  $slot = $slotQ->fetch();
  if (!$slot || (int)$slot['is_available'] !== 1 || (int)$slot['is_closed'] === 1) {
    throw new Exception("Slot not available");
  }

  // next queue number for that doctor/date
  $maxQ = $pdo->prepare("SELECT COUNT(*) FROM appointments a JOIN time_slots ts ON ts.id=a.slot_id WHERE a.doctor_id=? AND ts.day_date=?");
  $maxQ->execute([$doctor_id, $slot['day_date']]);
  $n = (int)$maxQ->fetchColumn() + 1;
  $queue_no = mk_queue_no($n);

  $ins = $pdo->prepare("INSERT INTO appointments (doctor_id, slot_id, patient_name, phone, queue_no) VALUES (?,?,?,?,?)");
  $ins->execute([$doctor_id, $slot_id, $patient_name, $phone, $queue_no]);

  $pdo->prepare("UPDATE time_slots SET is_available=0 WHERE id=?")->execute([$slot_id]);

  $appointment_id = (int)$pdo->lastInsertId();

  // queue SMS (optional)
  $msgText = "Booked: ID $appointment_id, Queue $queue_no, Date ".$slot['day_date']." Time ".substr($slot['time_from'],0,5);
  $pdo->prepare("INSERT INTO sms_queue (phone, message) VALUES (?,?)")->execute([$phone, $msgText]);

  $pdo->commit();

} catch (Exception $e) {
  $pdo->rollBack();
  die("This time slot is already taken or closed. Please pick another.");
}

page_header("Booked");
?>
<div class="container py-5" style="max-width:820px">
  <div class="card p-4 shadow-sm text-center">
    <h3 class="text-success">Booked ✅</h3>
    <p class="fs-5 mt-3">Ticket ID: <b><?= (int)$appointment_id ?></b></p>
    <p class="fs-5">Queue Number: <b><?= h($queue_no) ?></b></p>
    <p class="text-muted mb-2">Save your Ticket ID to track/cancel/check-in.</p>

    <div class="d-flex gap-2 justify-content-center flex-wrap mt-3">
      <a class="btn btn-primary" href="track.php">My Booking</a>
      <a class="btn btn-outline-secondary" href="index.php">New Booking</a>
      <a class="btn btn-outline-dark" href="waiting_screen.php" target="_blank">Waiting Screen</a>
    </div>

    <div class="alert alert-info small mt-4">
      SMS is queued (optional). If you connect a provider, messages can be sent automatically.
    </div>
  </div>
</div>
<?php page_footer(); ?>
