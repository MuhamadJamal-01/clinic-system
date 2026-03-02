<?php
require "auth.php";
require "../layout.php";
require "nav.php";

$role = $_SESSION['admin_role'] ?? '';
$myDoctor = (int)($_SESSION['admin_doctor_id'] ?? 0);
$today = date('Y-m-d');

$doctor_id = (int)($_GET['doctor_id'] ?? 0);
if($role==='DOCTOR') $doctor_id = $myDoctor;

$docs = $pdo->query("SELECT id,name FROM doctors WHERE is_active=1 ORDER BY name")->fetchAll();

if($_SERVER['REQUEST_METHOD']==='POST'){
  csrf_check();
  $doctor_id = (int)($_POST['doctor_id'] ?? 0);
  $action = $_POST['action'] ?? '';

  if($role==='DOCTOR') $doctor_id = $myDoctor;
  if(!$doctor_id) die("Select doctor");

  if($action==='next'){
    // Next checked-in first, else next approved/pending
    $q = $pdo->prepare("
      SELECT a.queue_no
      FROM appointments a
      JOIN time_slots ts ON ts.id=a.slot_id
      WHERE a.doctor_id=? AND ts.day_date=? AND a.status IN ('CHECKED_IN','APPROVED','PENDING')
      ORDER BY (a.status='CHECKED_IN') DESC, ts.time_from ASC, a.id ASC
      LIMIT 1
    ");
    $q->execute([$doctor_id,$today]);
    $row = $q->fetch();
    $next = $row ? $row['queue_no'] : null;

    $pdo->prepare("INSERT INTO queue_state (doctor_id, day_date, current_queue_no) VALUES (?,?,?)
                   ON DUPLICATE KEY UPDATE current_queue_no=VALUES(current_queue_no)")
        ->execute([$doctor_id,$today,$next]);

    audit($pdo,'QUEUE_NEXT',"doctor_id=$doctor_id current=$next");
  }

  if($action==='clear'){
    $pdo->prepare("INSERT INTO queue_state (doctor_id, day_date, current_queue_no) VALUES (?,?,NULL)
                   ON DUPLICATE KEY UPDATE current_queue_no=NULL")
        ->execute([$doctor_id,$today]);
    audit($pdo,'QUEUE_CLEAR',"doctor_id=$doctor_id");
  }

  header("Location: queue.php?doctor_id=".$doctor_id);
  exit;
}

$current = null;
if($doctor_id){
  $st = $pdo->prepare("SELECT current_queue_no FROM queue_state WHERE doctor_id=? AND day_date=?");
  $st->execute([$doctor_id,$today]);
  $current = $st->fetchColumn() ?: null;
}

$list = [];
if($doctor_id){
  $st = $pdo->prepare("
    SELECT a.id, a.queue_no, a.patient_name, a.phone, a.status, ts.time_from
    FROM appointments a
    JOIN time_slots ts ON ts.id=a.slot_id
    WHERE a.doctor_id=? AND ts.day_date=? AND a.status IN ('CHECKED_IN','APPROVED','PENDING')
    ORDER BY (a.status='CHECKED_IN') DESC, ts.time_from ASC, a.id ASC
    LIMIT 50
  ");
  $st->execute([$doctor_id,$today]);
  $list = $st->fetchAll();
}

page_header("Queue");
?>
<div class="container py-4" style="max-width:1100px">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <div>
      <h3 class="m-0">Queue</h3>
      <div class="text-muted small">Controls the public waiting screen (Now Serving).</div>
    </div>
    <?php admin_nav('queue'); ?>
  </div>

  <div class="card p-3 shadow-sm mb-3">
    <form method="get" class="row g-2 align-items-end">
      <div class="col-md-6">
        <label class="form-label">Doctor</label>
        <select name="doctor_id" class="form-select" <?= $role==='DOCTOR'?'disabled':'' ?>>
          <option value="">-- Select --</option>
          <?php foreach($docs as $d): ?>
            <option value="<?= (int)$d['id'] ?>" <?= $doctor_id==(int)$d['id']?'selected':'' ?>><?= h($d['name']) ?></option>
          <?php endforeach; ?>
        </select>
        <?php if($role==='DOCTOR'): ?><input type="hidden" name="doctor_id" value="<?= (int)$doctor_id ?>"><?php endif; ?>
      </div>
      <div class="col-md-6 d-flex gap-2">
        <a class="btn btn-outline-dark w-100" href="../waiting_screen.php" target="_blank">Open Waiting Screen</a>
      </div>
    </form>
  </div>

  <?php if($doctor_id): ?>
    <div class="row g-3">
      <div class="col-lg-4">
        <div class="card p-4 shadow-sm">
          <div class="text-muted small">Now Serving</div>
          <div class="display-5 fw-bold"><?= h($current ?? '--') ?></div>

          <form method="post" class="d-flex gap-2 mt-3">
            <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
            <input type="hidden" name="doctor_id" value="<?= (int)$doctor_id ?>">
            <button name="action" value="next" class="btn btn-primary w-100">Next</button>
            <button name="action" value="clear" class="btn btn-outline-danger w-100">Clear</button>
          </form>

          <div class="text-muted small mt-3">
            Priority: CHECKED_IN first, then APPROVED/PENDING.
          </div>
        </div>
      </div>

      <div class="col-lg-8">
        <div class="card p-3 shadow-sm">
          <h5 class="mb-2">Today Waiting List</h5>
          <div class="table-responsive">
            <table class="table table-sm table-striped align-middle m-0">
              <thead><tr><th>Queue</th><th>Name</th><th>Status</th><th>Time</th></tr></thead>
              <tbody>
              <?php foreach($list as $r): ?>
                <tr>
                  <td><b><?= h($r['queue_no']) ?></b></td>
                  <td><?= h($r['patient_name']) ?></td>
                  <td><?= h($r['status']) ?><?= $r['status']==='CHECKED_IN'?' ✅':'' ?></td>
                  <td><?= substr($r['time_from'],0,5) ?></td>
                </tr>
              <?php endforeach; ?>
              <?php if(empty($list)): ?><tr><td colspan="4" class="text-center text-muted py-3">No waiting patients.</td></tr><?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  <?php else: ?>
    <div class="alert alert-info">Select a doctor to manage their queue.</div>
  <?php endif; ?>
</div>
<?php page_footer(); ?>
