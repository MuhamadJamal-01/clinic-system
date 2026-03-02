<?php
require "../config.php";
require "../layout.php";
start_secure_session();

$msg = "";
$_SESSION['login_tries'] = $_SESSION['login_tries'] ?? 0;
$_SESSION['lock_until']  = $_SESSION['lock_until'] ?? 0;

if (time() < (int)$_SESSION['lock_until']) {
  $msg = "Too many attempts. Try again later.";
} else if ($_SERVER["REQUEST_METHOD"] === "POST") {
  csrf_check();
  $username = trim($_POST["username"] ?? "");
  $password = trim($_POST["password"] ?? "");

  $stmt = $pdo->prepare("SELECT * FROM admins WHERE username=? AND is_active=1 LIMIT 1");
  $stmt->execute([$username]);
  $admin = $stmt->fetch();

  if ($admin && password_verify($password, $admin["password_hash"])) {
    session_regenerate_id(true);
    $_SESSION["admin_id"] = (int)$admin["id"];
    $_SESSION["admin_user"] = $admin["username"];
    $_SESSION["admin_role"] = $admin["role"];
    $_SESSION["admin_doctor_id"] = $admin["doctor_id"];
    $_SESSION['login_tries'] = 0;
    $_SESSION['lock_until'] = 0;
    audit($pdo, "LOGIN_OK", "user=".$username);
    header("Location: dashboard.php");
    exit;
  } else {
    $_SESSION['login_tries'] = (int)$_SESSION['login_tries'] + 1;
    audit($pdo, "LOGIN_FAIL", "user=".$username);
    if ($_SESSION['login_tries'] >= 6) {
      $_SESSION['lock_until'] = time() + 60;
      $msg = "Too many attempts. Locked for 60 seconds.";
    } else {
      $msg = "Wrong username or password.";
    }
  }
}

page_header("Admin Login");
?>
<div class="container py-5" style="max-width:520px">
  <div class="card p-4 shadow-sm">
    <h3 class="mb-2">Admin Login</h3>
    <div class="text-muted small mb-3">Default manager: admin / 123456</div>
    <?php if($msg): ?><div class="alert alert-danger"><?= h($msg) ?></div><?php endif; ?>

    <form method="post" class="row g-3">
      <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
      <div class="col-12">
        <label class="form-label">Username</label>
        <input name="username" class="form-control" required>
      </div>
      <div class="col-12">
        <label class="form-label">Password</label>
        <input name="password" type="password" class="form-control" required>
      </div>
      <div class="col-12 d-flex gap-2">
        <button class="btn btn-primary w-100">Login</button>
        <a class="btn btn-secondary w-100" href="../index.php">Patient</a>
      </div>
    </form>
  </div>
</div>
<?php page_footer(); ?>
