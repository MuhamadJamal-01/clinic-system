<?php
require "config.php";
require "layout.php";

$msg=""; $err=""; $rows=[];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  csrf_check();
  $phone = normalize_phone(trim($_POST["phone"] ?? ""));
  $ticket = (int)($_POST["ticket_id"] ?? 0);

  if ($phone === "") {
    $err = "Phone is required.";
  } else {
    if ($ticket) {
      $st = $pdo->prepare("
        SELECT a.*, d.name doctor_name, ts.day_date, ts.time_from, ts.time_to
        FROM appointments a
        JOIN doctors d ON d.id=a.doctor_id
        JOIN time_slots ts ON ts.id=a.slot_id
        WHERE a.phone=? AND a.id=?
        LIMIT 1
      ");
      $st->execute([$phone, $ticket]);
      $one = $st->fetch();
      if ($one) $rows = [$one];
      else $err = "No booking found for this phone + ticket.";
    } else {
      $st = $pdo->prepare("
        SELECT a.*, d.name doctor_name, ts.day_date, ts.time_from, ts.time_to
        FROM appointments a
        JOIN doctors d ON d.id=a.doctor_id
        JOIN time_slots ts ON ts.id=a.slot_id
        WHERE a.phone=?
        ORDER BY a.created_at DESC
        LIMIT 10
      ");
      $st->execute([$phone]);
      $rows = $st->fetchAll();
      if (!$rows) $err = "No bookings found for this phone.";
    }
  }
}

page_header("My Booking");
?>
<div class="container py-5" style="max-width:980px">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="m-0">My Booking</h3>
    <a class="btn btn-outline-secondary" href="index.php">Back</a>
  </div>

  <div class="card p-4 shadow-sm mb-3">
    <?php if($err): ?><div class="alert alert-danger"><?= h($err) ?></div><?php endif; ?>
    <form method="post" class="row g-3">
      <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
      <div class="col-md-6">
        <label class="form-label">Phone</label>
        <input name="phone" class="form-control" required placeholder="+9647...">
      </div>
      <div class="col-md-6">
        <label class="form-label">Ticket ID (optional)</label>
        <input name="ticket_id" type="number" class="form-control" placeholder="123">
      </div>
      <div class="col-12">
        <button class="btn btn-primary">Search</button>
      </div>
    </form>
  </div>

  <?php if($rows): ?>
    <div class="card p-3 shadow-sm">
      <div class="table-responsive">
        <table class="table table-striped align-middle m-0">
          <thead><tr><th>Ticket</th><th>Queue</th><th>Doctor</th><th>Date</th><th>Time</th><th>Status</th><th style="width:240px">Actions</th></tr></thead>
          <tbody>
          <?php foreach($rows as $r): ?>
            <tr>
              <td><?= (int)$r['id'] ?></td>
              <td><b><?= h($r['queue_no']) ?></b></td>
              <td><?= h($r['doctor_name']) ?></td>
              <td><?= h($r['day_date']) ?></td>
              <td><?= substr($r['time_from'],0,5) ?>-<?= substr($r['time_to'],0,5) ?></td>
              <td><?= h($r['status']) ?></td>
              <td class="d-flex gap-2 flex-wrap">
                <form method="post" action="checkin.php" class="m-0">
                  <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
                  <input type="hidden" name="ticket_id" value="<?= (int)$r['id'] ?>">
                  <button class="btn btn-sm btn-success" <?= ($r['status']==='CANCELLED' || $r['status']==='DONE')?'disabled':'' ?>>Check-in</button>
                </form>
                <a class="btn btn-sm btn-outline-danger" href="cancel_request.php?ticket_id=<?= (int)$r['id'] ?>">Cancel</a>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  <?php endif; ?>
</div>
<?php page_footer(); ?>
