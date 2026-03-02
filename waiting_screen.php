<?php
require "config.php";
require "layout.php";

$today = date('Y-m-d');
$doctors = $pdo->query("SELECT id,name,specialty FROM doctors WHERE is_active=1 ORDER BY name")->fetchAll();

$states = [];
$st = $pdo->prepare("SELECT * FROM queue_state WHERE day_date=?");
$st->execute([$today]);
foreach($st->fetchAll() as $r){ $states[(int)$r['doctor_id']] = $r['current_queue_no']; }

page_header("Waiting Screen");
?>
<div class="container py-5" style="max-width:980px">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="m-0">Waiting Screen</h3>
    <div class="text-muted small">Date: <?= h($today) ?></div>
  </div>

  <div class="row g-3">
    <?php foreach($doctors as $d): ?>
      <div class="col-md-6">
        <div class="card p-4 shadow-sm">
          <div class="d-flex justify-content-between">
            <div>
              <h4 class="m-0"><?= h($d['name']) ?></h4>
              <div class="text-muted"><?= h($d['specialty'] ?? '') ?></div>
            </div>
            <div class="text-end">
              <div class="text-muted small">Now Serving</div>
              <div class="display-6 fw-bold"><?= h($states[(int)$d['id']] ?? '--') ?></div>
            </div>
          </div>
          <div class="text-muted small mt-2">Refresh this page to update.</div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</div>
<?php page_footer(); ?>
