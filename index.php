<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';

$visitor  = find_visitor();
$maxFiles = env_int('MAX_FILES', 5);
$maxMb    = env_int('MAX_FILE_MB', 5);
$seconds  = env_int('DISPLAY_SECONDS', 10);
$flash    = take_flash();
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Put your photo on the screen</title>
<link rel="stylesheet" href="assets/index.css">
</head>
<body>
<main class="booth">
  <header class="pitch">
    <h1>You, on the big screen.</h1>
    <?php if ($visitor): ?>
      <p class="lead">Good to see you again, <?= e($visitor['name']) ?>. Your new photos play first, then your earlier ones.</p>
    <?php else: ?>
      <p class="lead">Add your name and a photo. It plays on the display for <?= $seconds ?> seconds as soon as it finishes uploading.</p>
    <?php endif; ?>
  </header>

  <form class="sheet" action="upload.php" method="post" enctype="multipart/form-data" id="uploadForm" novalidate>
    <?= csrf_field() ?>
    <?php foreach ($flash as [$type, $msg]): ?>
      <p class="note <?= e($type) ?>" role="alert"><?= e($msg) ?></p>
    <?php endforeach; ?>

    <label class="field">
      <span>Your name</span>
      <input type="text" name="name" maxlength="60" required autocomplete="given-name"
             value="<?= e($visitor['name'] ?? '') ?>" placeholder="Name shown under your photo">
    </label>

    <div class="field">
      <span>Photos</span>
      <label class="drop" id="drop">
        <input type="file" name="photos[]" id="photos" accept="image/jpeg,image/png,image/webp" multiple required>
        <strong>Choose photos</strong>
        <small>JPEG, PNG or WebP. Up to <?= $maxFiles ?> photos, <?= $maxMb ?> MB each.</small>
      </label>
      <div class="stack" id="stack" aria-live="polite"></div>
      <p class="note warn" id="clientError" hidden></p>
    </div>

    <label class="consent">
      <input type="checkbox" name="consent" value="1" required>
      <span>I agree that my name and photos are shown in public on the display screen. I can delete them any time from <a href="me.php">My photos</a>.</span>
    </label>

    <button type="submit" id="send">Send to the screen</button>
  </form>

  <footer class="fine">
    <a href="me.php">My photos</a>
    <span>Photos are cleaned of location data and resized before they are stored.</span>
  </footer>
</main>
<script>
  window.LIMITS = { maxFiles: <?= $maxFiles ?>, maxBytes: <?= $maxMb * 1048576 ?> };
</script>
<script src="assets/index.js"></script>
</body>
</html>
