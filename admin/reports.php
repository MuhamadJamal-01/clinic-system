<?php
require "auth.php";
require "../layout.php";
require "nav.php";

$role = $_SESSION['admin_role'] ?? '';
$myDoctor = (int)($_SESSION['admin_doctor_id'] ?? 0);

$where = "";
$params = [];
if($role==='DOCTOR'){ $where=" WHERE a.doctor_id=?"; $params[]=$myDoctor; }

$perDoctor = $pdo->query("
  SELECT d.name AS doctor, COUNT(*) AS c
  FROM appointments a
  JOIN doctors d ON d.id=a.doctor_id
  JOIN time_slots ts ON ts.id=a.slot_id
  WHERE ts.day_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
  GROUP BY d.id
  ORDER BY c DESC
")->fetchAll();

$byStatus = $pdo->query("SELECT status, COUNT(*) c FROM appointments GROUP BY status")->fetchAll();
$audit = $pdo->query("SELECT * FROM audit_log ORDER BY created_at DESC LIMIT 80")->fetchAll();
$sms = $pdo->query("SELECT * FROM sms_queue ORDER BY created_at DESC LIMIT 50")->fetchAll();

page_header("Reports");
?>
<div class="container py-4" style="max-width:1200px">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <div><h3 class="m-0">Reports</h3><div class="text-muted small">Charts + audit log + SMS queue.</div></div>
    <?php admin_nav('rep'); ?>
  </div>

  <div class="row g-3">
    <div class="col-lg-6">
      <div class="card p-4 shadow-sm">
        <h5 class="mb-3">Bookings per Doctor (Last 30 Days)</h5>
        <canvas id="docChart" height="130"></canvas>
      </div>
    </div>
    <div class="col-lg-6">
      <div class="card p-4 shadow-sm">
        <h5 class="mb-3">Bookings by Status</h5>
        <canvas id="statusChart" height="130"></canvas>
      </div>
    </div>
  </div>

  <div class="card p-3 shadow-sm mt-3">
    <h5 class="mb-2">Audit Log</h5>
    <div class="table-responsive">
      <table class="table table-sm table-striped align-middle">
        <thead><tr><th>Time</th><th>User</th><th>Action</th><th>Details</th><th>IP</th></tr></thead>
        <tbody>
        <?php foreach($audit as $a): ?>
          <tr>
            <td><?= h($a['created_at']) ?></td>
            <td><?= h($a['admin_username'] ?? '-') ?></td>
            <td><span class="badge bg-dark"><?= h($a['action']) ?></span></td>
            <td><?= h($a['details'] ?? '') ?></td>
            <td><?= h($a['ip'] ?? '') ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card p-3 shadow-sm mt-3">
    <h5 class="mb-2">SMS Queue</h5>
    <div class="text-muted small mb-2">OTP and booking notifications are queued here.</div>
    <div class="table-responsive">
      <table class="table table-sm table-striped align-middle">
        <thead><tr><th>Time</th><th>Phone</th><th>Message</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach($sms as $s): ?>
          <tr>
            <td><?= h($s['created_at']) ?></td>
            <td><?= h($s['phone']) ?></td>
            <td><?= h($s['message']) ?></td>
            <td><?= h($s['status']) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
const perDoctor = <?= json_encode($perDoctor) ?>;
const byStatus = <?= json_encode($byStatus) ?>;
new Chart(document.getElementById('docChart'), {
  type: 'bar',
  data: { labels: perDoctor.map(x => x.doctor), datasets: [{ label: 'Bookings', data: perDoctor.map(x => Number(x.c)) }] },
  options: { responsive: true }
});
new Chart(document.getElementById('statusChart'), {
  type: 'doughnut',
  data: { labels: byStatus.map(x => x.status), datasets: [{ label: 'Count', data: byStatus.map(x => Number(x.c)) }] },
  options: { responsive: true }
});
</script>
<?php page_footer(); ?>
