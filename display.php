<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';
$secs = env_int('DISPLAY_SECONDS', 10);
$prev = env_int('PREVIOUS_SECONDS', 6);
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Visitor screen</title>
<link rel="stylesheet" href="assets/display.css">
</head>
<body data-seconds="<?= $secs ?>" data-prev-seconds="<?= $prev ?>">
<div class="layer" id="l0"><div class="blur"></div><img alt=""></div>
<div class="layer" id="l1"><div class="blur"></div><img alt=""></div>

<div class="caption" id="caption" hidden>
  <span class="tag" id="tag"></span>
  <span class="who" id="who"></span>
</div>

<div class="idle" id="idle">
  <p class="big">Be the first on this screen.</p>
  <p>Open <strong id="joinUrl"></strong> on your phone, add your name and a photo.</p>
</div>
<div class="join" id="join" hidden>Add yours: <strong id="joinUrl2"></strong></div>
<div class="offline" id="offline" hidden>Connection lost. Retrying...</div>
<script src="assets/display.js"></script>
</body>
</html>
