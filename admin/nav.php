<?php
function admin_nav(string $active=''): void {
  $role = $_SESSION['admin_role'] ?? '';
  ?>
  <div class="d-flex gap-2 flex-wrap">
    <a class="btn btn-outline-secondary <?= $active==='dash'?'active':'' ?>" href="dashboard.php">Dashboard</a>
    <a class="btn btn-outline-secondary <?= $active==='apps'?'active':'' ?>" href="appointments.php">Appointments</a>
    <a class="btn btn-outline-primary <?= $active==='slots'?'active':'' ?>" href="slots.php">Slots</a>
    <a class="btn btn-outline-dark <?= $active==='queue'?'active':'' ?>" href="queue.php">Queue</a>
    <a class="btn btn-outline-dark <?= $active==='docs'?'active':'' ?>" href="doctors.php">Doctors</a>
    <?php if($role==='MANAGER'): ?>
      <a class="btn btn-outline-dark <?= $active==='users'?'active':'' ?>" href="users.php">Users</a>
    <?php endif; ?>
    <a class="btn btn-outline-dark <?= $active==='rep'?'active':'' ?>" href="reports.php">Reports</a>
    <a class="btn btn-outline-danger" href="logout.php">Logout</a>
  </div>
<?php } ?>
