<?php
// OPTIONAL SMS provider integration. Disabled by default.
function sms_send(string $phone, string $message): array {
  return ['ok'=>false, 'response'=>'SMS disabled (no provider configured)'];
}
