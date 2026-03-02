<?php
require "auth.php";
require "../layout.php";
require "nav.php";

require_role(['MANAGER','RECEPTION']);

$msg=""; $err="";
$docs = $pdo->query("SELECT * FROM doctors WHERE is_active=1 ORDER BY name")->fetchAll();

if($_SERVER['REQUEST_METHOD']==='POST'){
  csrf_check();
  $doctor_id=(int)($_POST['doctor_id']??0);
  $start_date=$_POST['start_date']??'';
  $end_date=$_POST['end_date']??'';
  $mode=$_POST['mode']??'range';
  $close_date=$_POST['close_date']??'';

  if($mode==='close'){
    if(!$doctor_id || !$close_date){ $err="Select doctor and date to close."; }
    else{
      // Mark all slots closed for that date (or create closure record by inserting closed slots if none)
      // easiest: update existing slots and also create a 'closed marker' slot if none exists
      $pdo->prepare("UPDATE time_slots SET is_closed=1, is_available=0 WHERE doctor_id=? AND day_date=?")->execute([$doctor_id,$close_date]);
      $chk=$pdo->prepare("SELECT COUNT(*) FROM time_slots WHERE doctor_id=? AND day_date=?");
      $chk->execute([$doctor_id,$close_date]);
      if((int)$chk->fetchColumn()===0){
        $pdo->prepare("INSERT INTO time_slots (doctor_id, day_date, time_from, time_to, is_available, is_closed) VALUES (?,?,?,?,0,1)")
            ->execute([$doctor_id,$close_date,'00:00:00','00:00:00']);
      }
      audit($pdo,'CLOSE_DAY',"doctor_id=$doctor_id date=$close_date");
      $msg="Day closed: $close_date";
    }
  } else {
    if(!$doctor_id || !$start_date || !$end_date){ $err="Select doctor and date range."; }
    else{
      $doc=$pdo->prepare("SELECT * FROM doctors WHERE id=?");
      $doc->execute([$doctor_id]);
      $doc=$doc->fetch();
      if(!$doc){ $err="Doctor not found."; }
      else{
        $days=json_days_to_array($doc['working_days_json']);
        $slotMin=(int)$doc['slot_min'];
        $workStart=substr($doc['work_start'],0,5);
        $workEnd=substr($doc['work_end'],0,5);
        $bStart=$doc['break_start']?substr($doc['break_start'],0,5):null;
        $bEnd=$doc['break_end']?substr($doc['break_end'],0,5):null;

        $start=new DateTime($start_date);
        $end=new DateTime($end_date);
        if($end < $start){ $err="End date must be >= start date."; }
        else{
          $pdo->beginTransaction();
          $created=0; $skipped=0;

          $ins=$pdo->prepare("INSERT IGNORE INTO time_slots (doctor_id, day_date, time_from, time_to, is_available, is_closed) VALUES (?,?,?,?,1,0)");

          while($start <= $end){
            $d=$start->format('Y-m-d');
            $dow=day_of_week_int($d);
            if(!in_array($dow,$days,true)){ $start->modify('+1 day'); continue; }

            // generate slots for that day
            $t=new DateTime("$d $workStart");
            $tEnd=new DateTime("$d $workEnd");
            while($t < $tEnd){
              $s=clone $t;
              $e=(clone $t)->modify("+$slotMin minutes");
              if($e > $tEnd) break;

              // skip break time
              if($bStart && $bEnd){
                $bs=new DateTime("$d $bStart");
                $be=new DateTime("$d $bEnd");
                if($s < $be && $e > $bs){
                  $t = $be;
                  continue;
                }
              }

              $ins->execute([$doctor_id,$d,$s->format('H:i:s'),$e->format('H:i:s')]);
              if($ins->rowCount()>0) $created++; else $skipped++;
              $t=$e;
            }

            $start->modify('+1 day');
          }

          $pdo->commit();
          audit($pdo,'CREATE_SLOTS_RANGE',"doctor_id=$doctor_id created=$created skipped=$skipped");
          $msg="Slots generated. Created=$created (Skipped existing=$skipped).";
        }
      }
    }
  }
}

page_header("Slots");
?>
<div class="container py-4" style="max-width:1100px">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <div><h3 class="m-0">Slots</h3><div class="text-muted small">Generate a week/month in one click. Closures supported.</div></div>
    <?php admin_nav('slots'); ?>
  </div>

  <?php if($msg): ?><div class="alert alert-success"><?= h($msg) ?></div><?php endif; ?>
  <?php if($err): ?><div class="alert alert-danger"><?= h($err) ?></div><?php endif; ?>

  <div class="row g-3">
    <div class="col-lg-7">
      <div class="card p-4 shadow-sm">
        <h5>Generate Slots (Range)</h5>
        <form method="post" class="row g-3 mt-1">
          <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
          <input type="hidden" name="mode" value="range">

          <div class="col-md-6">
            <label class="form-label">Doctor</label>
            <select name="doctor_id" class="form-select" required>
              <option value="">-- Select --</option>
              <?php foreach($docs as $d): ?>
                <option value="<?= (int)$d['id'] ?>"><?= h($d['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label">Start date</label>
            <input type="date" name="start_date" class="form-control" required>
          </div>
          <div class="col-md-3">
            <label class="form-label">End date</label>
            <input type="date" name="end_date" class="form-control" required>
          </div>

          <div class="col-12">
            <button class="btn btn-primary">Generate</button>
          </div>
        </form>

        <div class="text-muted small mt-3">
          Uses the doctor's schedule: work hours, slot length, break time, working days.
        </div>
      </div>
    </div>

    <div class="col-lg-5">
      <div class="card p-4 shadow-sm">
        <h5>Close a Day (Holiday)</h5>
        <form method="post" class="row g-3 mt-1">
          <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
          <input type="hidden" name="mode" value="close">

          <div class="col-md-7">
            <label class="form-label">Doctor</label>
            <select name="doctor_id" class="form-select" required>
              <option value="">-- Select --</option>
              <?php foreach($docs as $d): ?>
                <option value="<?= (int)$d['id'] ?>"><?= h($d['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-5">
            <label class="form-label">Date</label>
            <input type="date" name="close_date" class="form-control" required>
          </div>
          <div class="col-12">
            <button class="btn btn-outline-danger">Close Day</button>
          </div>
        </form>
        <div class="text-muted small mt-3">Closing disables all slots on that date.</div>
      </div>
    </div>
  </div>
</div>
<?php page_footer(); ?>
