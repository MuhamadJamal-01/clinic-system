<?php
require "config.php";
require "layout.php";

$doctor_id = (int)($_GET['doctor_id'] ?? 0);
$day_date  = $_GET['day_date'] ?? "";
if (!$doctor_id || !$day_date) { header("Location: index.php"); exit; }

$docStmt = $pdo->prepare("SELECT * FROM doctors WHERE id=? AND is_active=1");
$docStmt->execute([$doctor_id]);
$doctor = $docStmt->fetch();
if (!$doctor) { die("Doctor not found"); }

$slotStmt = $pdo->prepare("
  SELECT * FROM time_slots
  WHERE doctor_id=? AND day_date=? AND is_available=1 AND is_closed=0
  ORDER BY time_from
");
$slotStmt->execute([$doctor_id, $day_date]);
$slots = $slotStmt->fetchAll();

page_header("Choose Slot");
?>
<div class="container py-5" style="max-width:980px">
  <div class="card p-4 shadow-sm">
    <div class="d-flex justify-content-between align-items-start">
      <div>
        <h4 class="m-0"><?= h($doctor['name']) ?></h4>
        <div class="text-muted">
          <?= $doctor['specialty'] ? h($doctor['specialty'])." • " : "" ?>
          Date: <?= h($day_date) ?>
        </div>
      </div>
      <a class="btn btn-outline-secondary" href="index.php">Back</a>
    </div>

    <?php if (empty($slots)): ?>
      <div class="alert alert-warning mt-3">
        No available time slots for this date.
        <div class="small mt-1">Ask admin to generate slots (or doctor may be off that day).</div>
      </div>
    <?php else: ?>
      <form method="post" action="success.php" class="row g-3 mt-2">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="doctor_id" value="<?= (int)$doctor_id ?>">
        <input type="hidden" name="day_date" value="<?= h($day_date) ?>">

        <div class="col-md-6">
          <label class="form-label">Patient Name</label>
          <input type="text" name="patient_name" class="form-control" required maxlength="120">
        </div>
        <div class="col-md-6">
          <label class="form-label">Phone</label>
          <input type="text" name="phone" class="form-control" required maxlength="30" placeholder="+9647...">
        </div>

        <div class="col-12">
          <label class="form-label">Time</label>
          <select name="slot_id" class="form-select" required>
            <?php foreach($slots as $s): ?>
              <option value="<?= (int)$s['id'] ?>"><?= substr($s['time_from'],0,5) ?> - <?= substr($s['time_to'],0,5) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-12 d-flex gap-2">
          <button class="btn btn-success">Book</button>
          <a class="btn btn-secondary" href="index.php">Cancel</a>
        </div>
      </form>
    <?php endif; ?>
  </div>
</div>
<?php page_footer(); ?>
