<?php
require_once __DIR__ . '/helpers.php';
function page_header(string $title): void { ?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title><?= h($title) ?></title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="/clinic/assets/app.css">
</head>
<body class="bg-light">
<?php }
function page_footer(): void { ?>
</body>
</html>
<?php }
