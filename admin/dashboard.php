<?php
require "auth.php";
require "../layout.php";
require "nav.php";

$today = date('Y-m-d');

// If DOCTOR role: filter to their doctor_id
$filterDoctor = null;
if (($_SESSION['admin_role'] ?? '') === 'DOCTOR') $filterDoctor = (int)($_SESSION['admin_doctor_id'] ?? 0);

$where = "";
$params = [];
if ($filterDoctor) { $where = " AND a.doctor_id=?"; $params[] = $filterDoctor; }

$todaySql = "SELECT COUNT(*) FROM appointments a JOIN time_slots ts ON ts.id=a.slot_id WHERE ts.day_date=? $where";
$st = $pdo->prepare($todaySql);
$st->execute(array_merge([$today], $params));
$today_total = (int)$st->fetchColumn();

$byStatus = ['PENDING'=>0,'APPROVED'=>0,'CHECKED_IN'=>0,'DONE'=>0,'CANCELLED'=>0];
$bsSql = "SELECT status, COUNT(*) c FROM appointments a WHERE 1=1 $where GROUP BY status";
$bs = $pdo->prepare($bsSql);
$bs->execute($params);
foreach($bs->fetchAll() as $r){ $byStatus[$r['status']] = (int)$r['c']; }

$rows7Sql = "
  SELECT ts.day_date AS d, COUNT(*) AS c
  FROM appointments a
  JOIN time_slots ts ON ts.id=a.slot_id
  WHERE ts.day_date >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) $where
  GROUP BY ts.day_date
  ORDER BY ts.day_date
";
$rows7 = $pdo->prepare($rows7Sql);
$rows7->execute($params);
$rows7 = $rows7->fetchAll();

page_header("Dashboard");
?>
<div class="container py-4" style="max-width:1200px">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <div>
      <h3 class="m-0">Dashboard</h3>
      <div class="text-muted small">User: <?= h($_SESSION['admin_user'] ?? '') ?> • Role: <?= h($_SESSION['admin_role'] ?? '') ?></div>
    </div>
    <?php admin_nav('dash'); ?>
  </div>

  <div class="row g-3">
    <div class="col-md-3"><div class="card p-3 shadow-sm"><div class="text-muted small">Today</div><div class="fs-4"><?= $today_total ?></div></div></div>
    <?php foreach(['PENDING','APPROVED','CHECKED_IN','DONE','CANCELLED'] as $s): ?>
      <div class="col-md-2"><div class="card p-3 shadow-sm"><div class="text-muted small"><?= h($s) ?></div><div class="fs-4"><?= (int)$byStatus[$s] ?></div></div></div>
    <?php endforeach; ?>
  </div>

  <div class="card p-4 shadow-sm mt-3">
    <h5 class="mb-3">Bookings (Last 7 Days)</h5>
    <canvas id="chart7" height="90"></canvas>
  </div>

  <div class="card p-3 shadow-sm mt-3">
    <div class="d-flex justify-content-between align-items-center">
      <div>
        <b>Waiting Screen</b>
        <div class="text-muted small">Open on TV/monitor.</div>
      </div>
      <a class="btn btn-outline-dark" href="../waiting_screen.php" target="_blank">Open</a>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
const data7 = <?= json_encode($rows7) ?>;
const labels = data7.map(x => x.d);
const values = data7.map(x => Number(x.c));
new Chart(document.getElementById('chart7'), {
  type: 'line',
  data: { labels, datasets: [{ label: 'Bookings', data: values }] },
  options: { responsive: true }
});
</script>
<?php page_footer(); ?>
