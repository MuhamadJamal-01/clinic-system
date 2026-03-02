<?php
require "config.php";
require "layout.php";

$ticket_id = (int)($_GET['ticket_id'] ?? 0);
if(!$ticket_id) die("Invalid");

page_header("Confirm Cancel");
?>
<div class="container py-5" style="max-width:560px">
  <div class="card p-4 shadow-sm">
    <h4 class="mb-3">Enter OTP</h4>
    <div class="text-muted small mb-3">OTP was queued to your phone. Enter it below.</div>

    <form method="post" action="cancel_finish.php" class="row g-3">
      <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
      <input type="hidden" name="ticket_id" value="<?= (int)$ticket_id ?>">
      <div class="col-12">
        <label class="form-label">OTP Code</label>
        <input name="otp" class="form-control" required maxlength="6">
      </div>
      <div class="col-12 d-flex gap-2">
        <button class="btn btn-danger w-100">Cancel Booking</button>
        <a class="btn btn-secondary w-100" href="track.php">Back</a>
      </div>
    </form>
  </div>
</div>
<?php page_footer(); ?>
