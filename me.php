<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';

$visitor = find_visitor();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$visitor || !csrf_ok()) {
        flash('error', 'Your session expired. Please try again.');
        header('Location: me.php');
        exit;
    }
    $pdo = db();
    if (($_POST['action'] ?? '') === 'delete_one') {
        $st = $pdo->prepare('SELECT id, filename FROM photos WHERE id = ? AND visitor_id = ?');
        $st->execute([(int) ($_POST['id'] ?? 0), $visitor['id']]);
        if ($p = $st->fetch()) {
            $pdo->prepare('DELETE FROM photos WHERE id = ?')->execute([$p['id']]);
            @unlink(photo_dir() . '/' . $p['filename']);
            flash('ok', 'Photo deleted. It will not be shown again.');
        }
    } elseif (($_POST['action'] ?? '') === 'delete_all') {
        $st = $pdo->prepare('SELECT filename FROM photos WHERE visitor_id = ?');
        $st->execute([$visitor['id']]);
        foreach ($st->fetchAll() as $p) {
            @unlink(photo_dir() . '/' . $p['filename']);
        }
        $pdo->prepare('DELETE FROM visitors WHERE id = ?')->execute([$visitor['id']]);  // photos cascade
        set_visitor_cookie('', true);
        flash('ok', 'Everything is deleted: your name, your photos and the cookie that identified you.');
    }
    header('Location: me.php');
    exit;
}

$photos = [];
if ($visitor) {
    $st = db()->prepare('SELECT id, filename, created_at FROM photos WHERE visitor_id = ? ORDER BY id DESC');
    $st->execute([$visitor['id']]);
    $photos = $st->fetchAll();
}
$flash = take_flash();
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>My photos</title>
<link rel="stylesheet" href="assets/me.css">
</head>
<body>
<header class="top">
  <h1>My photos</h1>
  <a href="index.php">Add photos</a>
</header>
<main>
  <?php foreach ($flash as [$type, $msg]): ?>
    <p class="msg <?= e($type) ?>" role="status"><?= e($msg) ?></p>
  <?php endforeach; ?>

  <?php if (!$visitor): ?>
    <p class="empty">This browser has no photos on the screen yet. Photos are linked to the browser you uploaded from, so open this page on the same phone or computer.</p>
  <?php elseif (!$photos): ?>
    <p class="empty">No photos left under the name <?= e($visitor['name']) ?>. You can still delete your name and cookie below.</p>
  <?php else: ?>
    <p class="count"><?= e($visitor['name']) ?>, you have <?= count($photos) ?> photo<?= count($photos) === 1 ? '' : 's' ?> that can appear on the screen.</p>
    <ul class="strip">
      <?php foreach ($photos as $p): ?>
        <li>
          <img src="uploads/<?= e($p['filename']) ?>" alt="Your photo from <?= e(date('j M Y, H:i', strtotime($p['created_at']))) ?>" loading="lazy">
          <form method="post" onsubmit="return confirm('Delete this photo for good?')">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delete_one">
            <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
            <button>Delete</button>
          </form>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>

  <?php if ($visitor): ?>
  <form method="post" class="wipe" onsubmit="return confirm('Delete your name, all photos and your cookie?')">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="delete_all">
    <p>Want out completely? This removes your name, every photo and the cookie that recognises you.</p>
    <button>Delete everything about me</button>
  </form>
  <?php endif; ?>
</main>
</body>
</html>
