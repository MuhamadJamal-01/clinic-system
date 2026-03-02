<?php
require "config.php";
require "layout.php";

$doctors = $pdo->query("SELECT * FROM doctors WHERE is_active=1 ORDER BY name")->fetchAll();
page_header(APP_NAME);
?>
<div class="container py-5" style="max-width:980px">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <div>
      <h3 class="m-0">Clinic Booking</h3>
      <div class="text-muted small">Pick a doctor and date. Working hours are set per doctor.</div>
    </div>
    <div class="d-flex gap-2">
      <a class="btn btn-outline-dark" href="track.php">My Booking</a>
      <a class="btn btn-outline-dark" href="admin/login.php">Admin</a>
    </div>
  </div>

  <div class="card p-4 shadow-sm">
    <form method="get" action="book.php" class="row g-3">
      <div class="col-md-6">
        <label class="form-label">Doctor</label>
        <select name="doctor_id" class="form-select" required>
          <option value="">-- Select --</option>
          <?php foreach($doctors as $d): ?>
            <option value="<?= (int)$d['id'] ?>"><?= h($d['name']) ?><?= $d['specialty'] ? " (" . h($d['specialty']) . ")" : "" ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="col-md-6">
        <label class="form-label">Date</label>
        <input type="date" name="day_date" class="form-control" required>
        <div class="form-text">If no slots appear, the clinic may be closed or slots not generated.</div>
      </div>

      <div class="col-12">
        <button class="btn btn-primary">Continue</button>
      </div>
    </form>
  </div>

  <div class="card p-3 shadow-sm mt-3">
    <b>Queue system</b>
    <div class="text-muted small">
      After booking you get a <b>Ticket ID</b> and a <b>Queue Number</b> (Q001...). You can check-in when you arrive.
    </div>
  </div>
</div>
<?php page_footer(); ?>
