<?php
require "auth.php";
require "../layout.php";
require "nav.php";

require_role(['MANAGER','RECEPTION']); // doctors can't edit doctors

$msg=""; $err="";

if($_SERVER['REQUEST_METHOD']==='POST'){
  csrf_check();
  $action = $_POST['action'] ?? '';

  if($action==='add'){
    $name = trim($_POST['name'] ?? '');
    $spec = trim($_POST['specialty'] ?? '');
    if($name===''){ $err='Name required.'; }
    else{
      $pdo->prepare("INSERT INTO doctors (name,specialty) VALUES (?,?)")->execute([$name, $spec!==''?$spec:null]);
      audit($pdo,'DOCTOR_ADD',"name=$name");
      $msg='Doctor added.';
    }
  }

  if($action==='save'){
    $id=(int)($_POST['id']??0);
    $name=trim($_POST['name']??'');
    $spec=trim($_POST['specialty']??'');
    $active = isset($_POST['is_active']) ? 1 : 0;

    $work_start = $_POST['work_start'] ?? '09:00';
    $work_end   = $_POST['work_end'] ?? '21:00';
    $slot_min   = (int)($_POST['slot_min'] ?? 20);

    $break_start = trim($_POST['break_start'] ?? '');
    $break_end   = trim($_POST['break_end'] ?? '');

    $days = $_POST['days'] ?? [];
    $days = array_values(array_map('intval', is_array($days)?$days:[]));
    $daysJson = json_encode($days);

    if(!$id || $name===''){ $err='Invalid data.'; }
    else{
      $pdo->prepare("UPDATE doctors
        SET name=?, specialty=?, is_active=?, work_start=?, work_end=?, slot_min=?,
            break_start=?, break_end=?, working_days_json=?
        WHERE id=?")
        ->execute([$name, $spec!==''?$spec:null, $active, $work_start.':00', $work_end.':00', $slot_min,
                   $break_start!==''?$break_start.':00':null, $break_end!==''?$break_end.':00':null, $daysJson, $id]);
      audit($pdo,'DOCTOR_SAVE',"id=$id");
      $msg='Saved.';
    }
  }
}

$docs = $pdo->query("SELECT * FROM doctors ORDER BY name")->fetchAll();

page_header("Doctors");
?>
<div class="container py-4" style="max-width:1200px">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <div><h3 class="m-0">Doctors</h3><div class="text-muted small">Disable instead of delete (keeps history).</div></div>
    <?php admin_nav('docs'); ?>
  </div>

  <?php if($msg): ?><div class="alert alert-success"><?= h($msg) ?></div><?php endif; ?>
  <?php if($err): ?><div class="alert alert-danger"><?= h($err) ?></div><?php endif; ?>

  <div class="row g-3">
    <div class="col-lg-4">
      <div class="card p-4 shadow-sm">
        <h5 class="mb-3">Add Doctor</h5>
        <form method="post" class="row g-3">
          <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
          <input type="hidden" name="action" value="add">
          <div class="col-12"><label class="form-label">Name</label><input name="name" class="form-control" required></div>
          <div class="col-12"><label class="form-label">Specialty</label><input name="specialty" class="form-control"></div>
          <div class="col-12"><button class="btn btn-primary w-100">Add</button></div>
        </form>
      </div>
    </div>

    <div class="col-lg-8">
      <div class="card p-3 shadow-sm">
        <div class="table-responsive">
          <table class="table table-striped align-middle">
            <thead>
              <tr><th>ID</th><th>Name</th><th>Schedule</th><th style="width:520px">Edit</th></tr>
            </thead>
            <tbody>
            <?php foreach($docs as $d): $days=json_days_to_array($d['working_days_json']); ?>
              <tr>
                <td><?= (int)$d['id'] ?></td>
                <td>
                  <?= h($d['name']) ?>
                  <?php if(!(int)$d['is_active']): ?> <span class="badge bg-secondary">DISABLED</span><?php endif; ?>
                  <div class="text-muted small"><?= h($d['specialty'] ?? '') ?></div>
                </td>
                <td class="small">
                  <div><b><?= substr($d['work_start'],0,5) ?>-<?= substr($d['work_end'],0,5) ?></b> • <?= (int)$d['slot_min'] ?> min</div>
                  <div>Break: <?= $d['break_start']?substr($d['break_start'],0,5):'--' ?> - <?= $d['break_end']?substr($d['break_end'],0,5):'--' ?></div>
                  <div>Days: <?= h($d['working_days_json']) ?></div>
                </td>
                <td>
                  <form method="post" class="row g-2">
                    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
                    <input type="hidden" name="action" value="save">
                    <input type="hidden" name="id" value="<?= (int)$d['id'] ?>">

                    <div class="col-md-4"><label class="form-label small m-0">Name</label><input name="name" class="form-control form-control-sm" value="<?= h($d['name']) ?>" required></div>
                    <div class="col-md-3"><label class="form-label small m-0">Specialty</label><input name="specialty" class="form-control form-control-sm" value="<?= h($d['specialty'] ?? '') ?>"></div>
                    <div class="col-md-2"><label class="form-label small m-0">Slot</label><input name="slot_min" type="number" min="5" max="120" class="form-control form-control-sm" value="<?= (int)$d['slot_min'] ?>"></div>
                    <div class="col-md-3 d-flex align-items-end">
                      <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="is_active" <?= (int)$d['is_active']?'checked':'' ?>>
                        <label class="form-check-label small">Active</label>
                      </div>
                    </div>

                    <div class="col-md-3"><label class="form-label small m-0">Work start</label><input name="work_start" type="time" class="form-control form-control-sm" value="<?= substr($d['work_start'],0,5) ?>"></div>
                    <div class="col-md-3"><label class="form-label small m-0">Work end</label><input name="work_end" type="time" class="form-control form-control-sm" value="<?= substr($d['work_end'],0,5) ?>"></div>
                    <div class="col-md-3"><label class="form-label small m-0">Break start</label><input name="break_start" type="time" class="form-control form-control-sm" value="<?= $d['break_start']?substr($d['break_start'],0,5):'' ?>"></div>
                    <div class="col-md-3"><label class="form-label small m-0">Break end</label><input name="break_end" type="time" class="form-control form-control-sm" value="<?= $d['break_end']?substr($d['break_end'],0,5):'' ?>"></div>

                    <div class="col-12">
                      <div class="small mb-1">Working days (0=Sun ... 6=Sat)</div>
                      <?php for($i=0;$i<=6;$i++): ?>
                        <label class="me-2 small">
                          <input type="checkbox" name="days[]" value="<?= $i ?>" <?= in_array($i,$days,true)?'checked':'' ?>> <?= $i ?>
                        </label>
                      <?php endfor; ?>
                    </div>

                    <div class="col-12">
                      <button class="btn btn-sm btn-success w-100">Save</button>
                    </div>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
<?php page_footer(); ?>
