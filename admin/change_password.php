<?php
require "auth.php";
require "../layout.php";
require "nav.php";

$msg=""; $err="";
if($_SERVER["REQUEST_METHOD"]==="POST"){
  csrf_check();
  $cur = $_POST["current_password"] ?? "";
  $n1  = $_POST["new_password"] ?? "";
  $n2  = $_POST["confirm_password"] ?? "";
  if(strlen($n1) < 8) $err="New password must be 8+ characters.";
  elseif($n1 !== $n2) $err="Passwords do not match.";
  else{
    $id=(int)$_SESSION["admin_id"];
    $st=$pdo->prepare("SELECT password_hash FROM admins WHERE id=?");
    $st->execute([$id]);
    $row=$st->fetch();
    if(!$row || !password_verify($cur,$row["password_hash"])) $err="Current password wrong.";
    else{
      $hash=password_hash($n1,PASSWORD_BCRYPT);
      $pdo->prepare("UPDATE admins SET password_hash=? WHERE id=?")->execute([$hash,$id]);
      audit($pdo,"CHANGE_PASSWORD",null);
      $msg="Password changed.";
    }
  }
}
page_header("Change Password");
?>
<div class="container py-5" style="max-width:560px">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="m-0">Change Password</h3>
    <?php admin_nav(''); ?>
  </div>

  <div class="card p-4 shadow-sm">
    <?php if($msg): ?><div class="alert alert-success"><?= h($msg) ?></div><?php endif; ?>
    <?php if($err): ?><div class="alert alert-danger"><?= h($err) ?></div><?php endif; ?>

    <form method="post" class="row g-3">
      <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
      <div class="col-12"><label class="form-label">Current</label><input type="password" name="current_password" class="form-control" required></div>
      <div class="col-12"><label class="form-label">New</label><input type="password" name="new_password" class="form-control" required></div>
      <div class="col-12"><label class="form-label">Confirm</label><input type="password" name="confirm_password" class="form-control" required></div>
      <div class="col-12"><button class="btn btn-primary w-100">Save</button></div>
    </form>
  </div>
</div>
<?php page_footer(); ?>
