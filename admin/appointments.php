<?php
require "auth.php";
require "../layout.php";
require "nav.php";

$role = $_SESSION['admin_role'] ?? '';
$myDoctor = (int)($_SESSION['admin_doctor_id'] ?? 0);

$doctor_id = (int)($_GET["doctor_id"] ?? 0);
$day_date  = $_GET["day_date"] ?? "";
$phone     = trim($_GET["phone"] ?? "");
$status    = $_GET["status"] ?? "";

$doctors = $pdo->query("SELECT id,name FROM doctors ORDER BY name")->fetchAll();

// Role filter
if($role==='DOCTOR'){
  $doctor_id = $myDoctor;
}

$sql = "SELECT a.*, d.name AS doctor_name, ts.day_date, ts.time_from, ts.time_to
        FROM appointments a
        JOIN doctors d ON d.id = a.doctor_id
        JOIN time_slots ts ON ts.id = a.slot_id
        WHERE 1=1";
$params = [];
if ($doctor_id) { $sql .= " AND a.doctor_id=?"; $params[] = $doctor_id; }
if ($day_date)  { $sql .= " AND ts.day_date=?"; $params[] = $day_date; }
if ($phone)     { $sql .= " AND a.phone LIKE ?"; $params[] = "%$phone%"; }
if ($status && in_array($status, ["PENDING","APPROVED","CHECKED_IN","DONE","CANCELLED"], true)) { $sql .= " AND a.status=?"; $params[] = $status; }
$sql .= " ORDER BY ts.day_date DESC, ts.time_from ASC, a.created_at DESC LIMIT 500";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

page_header("Appointments");
?>
<div class="container py-4" style="max-width:1200px">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <div>
      <h3 class="m-0">Appointments</h3>
      <div class="text-muted small">Tip: Use Queue page for "Next".</div>
    </div>
    <?php admin_nav('apps'); ?>
  </div>

  <div class="card p-3 shadow-sm mb-3">
    <form method="get" class="row g-2">
      <div class="col-md-3">
        <label class="form-label">Doctor</label>
        <select name="doctor_id" class="form-select" <?= $role==='DOCTOR'?'disabled':'' ?>>
          <option value="">All</option>
          <?php foreach($doctors as $d): ?>
            <option value="<?= (int)$d['id'] ?>" <?= $doctor_id==(int)$d['id']?'selected':'' ?>><?= h($d['name']) ?></option>
          <?php endforeach; ?>
        </select>
        <?php if($role==='DOCTOR'): ?><input type="hidden" name="doctor_id" value="<?= (int)$doctor_id ?>"><?php endif; ?>
      </div>
      <div class="col-md-2">
        <label class="form-label">Date</label>
        <input type="date" name="day_date" value="<?= h($day_date) ?>" class="form-control">
      </div>
      <div class="col-md-2">
        <label class="form-label">Phone</label>
        <input type="text" name="phone" value="<?= h($phone) ?>" class="form-control">
      </div>
      <div class="col-md-2">
        <label class="form-label">Status</label>
        <select name="status" class="form-select">
          <option value="">All</option>
          <?php foreach(['PENDING','APPROVED','CHECKED_IN','DONE','CANCELLED'] as $s): ?>
            <option value="<?= $s ?>" <?= $status===$s?'selected':'' ?>><?= $s ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3 d-flex align-items-end gap-2">
        <button class="btn btn-primary w-100">Search</button>
        <a class="btn btn-secondary w-100" href="appointments.php">Reset</a>
      </div>
    </form>
  </div>

  <div class="d-flex justify-content-end mb-2">
    <a class="btn btn-outline-dark btn-sm" href="export_csv.php?doctor_id=<?= (int)$doctor_id ?>&day_date=<?= h($day_date) ?>&status=<?= h($status) ?>">Export CSV</a>
  </div>

  <div class="card p-3 shadow-sm">
    <div class="table-responsive">
      <table class="table table-striped align-middle">
        <thead><tr>
          <th>Ticket</th><th>Queue</th><th>Doctor</th><th>Date</th><th>Time</th><th>Patient</th><th>Phone</th><th>Status</th><th style="width:340px">Actions</th>
        </tr></thead>
        <tbody>
        <?php foreach($rows as $r): ?>
          <tr>
            <td><?= (int)$r['id'] ?></td>
            <td><b><?= h($r['queue_no']) ?></b></td>
            <td><?= h($r['doctor_name']) ?></td>
            <td><?= h($r['day_date']) ?></td>
            <td><?= substr($r['time_from'],0,5) ?>-<?= substr($r['time_to'],0,5) ?></td>
            <td><?= h($r['patient_name']) ?></td>
            <td><?= h($r['phone']) ?></td>
            <td><?= h($r['status']) ?></td>
            <td class="d-flex gap-2 flex-wrap">
              <form method="post" action="action.php" class="m-0">
                <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
                <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                <input type="hidden" name="do" value="approve">
                <button class="btn btn-sm btn-success" <?= $r['status']==='APPROVED'?'disabled':'' ?>>Approve</button>
              </form>

              <form method="post" action="action.php" class="m-0">
                <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
                <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                <input type="hidden" name="do" value="done">
                <button class="btn btn-sm btn-outline-primary" <?= $r['status']==='DONE'?'disabled':'' ?>>Done</button>
              </form>

              <form method="post" action="action.php" class="m-0">
                <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
                <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                <input type="hidden" name="do" value="cancel">
                <button class="btn btn-sm btn-danger" <?= $r['status']==='CANCELLED'?'disabled':'' ?>>Cancel</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if(empty($rows)): ?><tr><td colspan="9" class="text-center text-muted py-4">No records.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php page_footer(); ?>
