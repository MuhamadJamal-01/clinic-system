<?php
require "auth.php";
require "../layout.php";
require "nav.php";

require_role(['MANAGER']);

$msg=""; $err="";
$docs = $pdo->query("SELECT id,name FROM doctors ORDER BY name")->fetchAll();

if($_SERVER['REQUEST_METHOD']==='POST'){
  csrf_check();
  $action=$_POST['action'] ?? '';

  if($action==='add'){
    $u=trim($_POST['username'] ?? '');
    $p=trim($_POST['password'] ?? '');
    $role=$_POST['role'] ?? 'RECEPTION';
    $doctor_id = (int)($_POST['doctor_id'] ?? 0);
    if($u==='' || $p===''){ $err="Username + password required."; }
    elseif(strlen($p) < 8){ $err="Password must be 8+ characters."; }
    else{
      if($role!=='DOCTOR') $doctor_id = 0;
      $hash=password_hash($p, PASSWORD_BCRYPT);
      try{
        $pdo->prepare("INSERT INTO admins (username,password_hash,role,doctor_id) VALUES (?,?,?,?)")
            ->execute([$u,$hash,$role,$doctor_id?:null]);
        audit($pdo,'USER_ADD',"u=$u role=$role");
        $msg="User created.";
      } catch(Exception $e){
        $err="Username already exists.";
      }
    }
  }

  if($action==='toggle'){
    $id=(int)($_POST['id']??0);
    $active=(int)($_POST['is_active']??0);
    $pdo->prepare("UPDATE admins SET is_active=? WHERE id=?")->execute([$active,$id]);
    audit($pdo,'USER_TOGGLE',"id=$id active=$active");
    $msg="Updated.";
  }
}

$users = $pdo->query("SELECT a.*, d.name doctor_name FROM admins a LEFT JOIN doctors d ON d.id=a.doctor_id ORDER BY a.id DESC")->fetchAll();

page_header("Users");
?>
<div class="container py-4" style="max-width:1100px">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <div><h3 class="m-0">Users & Roles</h3><div class="text-muted small">MANAGER can create staff accounts.</div></div>
    <?php admin_nav('users'); ?>
  </div>

  <?php if($msg): ?><div class="alert alert-success"><?= h($msg) ?></div><?php endif; ?>
  <?php if($err): ?><div class="alert alert-danger"><?= h($err) ?></div><?php endif; ?>

  <div class="row g-3">
    <div class="col-lg-4">
      <div class="card p-4 shadow-sm">
        <h5 class="mb-3">Create User</h5>
        <form method="post" class="row g-3">
          <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
          <input type="hidden" name="action" value="add">

          <div class="col-12"><label class="form-label">Username</label><input name="username" class="form-control" required></div>
          <div class="col-12"><label class="form-label">Password</label><input name="password" type="password" class="form-control" required></div>
          <div class="col-12">
            <label class="form-label">Role</label>
            <select name="role" class="form-select">
              <option value="RECEPTION">RECEPTION</option>
              <option value="DOCTOR">DOCTOR</option>
              <option value="MANAGER">MANAGER</option>
            </select>
            <div class="form-text">If role=DOCTOR, choose doctor below.</div>
          </div>
          <div class="col-12">
            <label class="form-label">Doctor (only for DOCTOR role)</label>
            <select name="doctor_id" class="form-select">
              <option value="">-- none --</option>
              <?php foreach($docs as $d): ?>
                <option value="<?= (int)$d['id'] ?>"><?= h($d['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-12"><button class="btn btn-primary w-100">Create</button></div>
        </form>
      </div>
    </div>

    <div class="col-lg-8">
      <div class="card p-3 shadow-sm">
        <div class="table-responsive">
          <table class="table table-striped align-middle">
            <thead><tr><th>ID</th><th>Username</th><th>Role</th><th>Doctor</th><th>Active</th></tr></thead>
            <tbody>
            <?php foreach($users as $u): ?>
              <tr>
                <td><?= (int)$u['id'] ?></td>
                <td><?= h($u['username']) ?></td>
                <td><span class="badge bg-dark"><?= h($u['role']) ?></span></td>
                <td><?= h($u['doctor_name'] ?? '-') ?></td>
                <td>
                  <form method="post" class="d-flex gap-2">
                    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
                    <input type="hidden" name="action" value="toggle">
                    <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                    <input type="hidden" name="is_active" value="<?= (int)$u['is_active']?0:1 ?>">
                    <button class="btn btn-sm <?= (int)$u['is_active']?'btn-success':'btn-outline-secondary' ?>">
                      <?= (int)$u['is_active']?'Active':'Disabled' ?>
                    </button>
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
