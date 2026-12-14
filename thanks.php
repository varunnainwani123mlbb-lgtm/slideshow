<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';

$visitor = find_visitor();
$n       = max(1, min(99, (int) ($_GET['n'] ?? 1)));
$secs    = env_int('DISPLAY_SECONDS', 10);
$flash   = take_flash();
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Sent to the screen</title>
<link rel="stylesheet" href="assets/thanks.css">
</head>
<body>
<main class="ticket">
  <div class="stub">
    <p class="admit">Now showing</p>
    <p class="who"><?= e($visitor['name'] ?? 'You') ?></p>
  </div>
  <div class="body">
    <h1><?= $n === 1 ? 'Your photo is in the queue.' : "Your $n photos are in the queue." ?></h1>
    <?php foreach ($flash as [$type, $msg]): ?>
      <p class="warn"><?= e($msg) ?></p>
    <?php endforeach; ?>
    <p>Look up at the display. Each new photo stays on screen for <?= $secs ?> seconds<?= $n > 1 ? ' and they play one after another' : '' ?>. If you have been here before, your earlier photos follow.</p>
    <div class="actions">
      <a class="primary" href="index.php">Add more photos</a>
      <a href="me.php">Review or delete my photos</a>
    </div>
  </div>
</main>
</body>
</html>
