<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

function back(string $msg): never
{
    flash('error', $msg);
    header('Location: index.php');
    exit;
}

if (!csrf_ok()) {
    back('Your session expired. Please try again.');
}
if (empty($_POST['consent'])) {
    back('Please tick the consent box. Photos are shown publicly, so we need your OK first.');
}
$name = clean_name((string) ($_POST['name'] ?? ''));
if ($name === null) {
    back('Please enter your name (1 to 60 characters, no < or > symbols).');
}

$maxFiles = env_int('MAX_FILES', 5);
$maxBytes = env_int('MAX_FILE_MB', 5) * 1048576;
$hourly   = env_int('HOURLY_LIMIT', 20);

// PHP drops the whole $_FILES array if the request exceeds post_max_size.
if (empty($_FILES['photos']) || !is_array($_FILES['photos']['name'])) {
    back('No photos arrived. The upload may be too large for the server (see README, "PHP limits").');
}

$files = [];
foreach ($_FILES['photos']['name'] as $i => $n) {
    $err = $_FILES['photos']['error'][$i];
    if ($err === UPLOAD_ERR_NO_FILE) {
        continue;
    }
    $files[] = ['tmp' => $_FILES['photos']['tmp_name'][$i], 'err' => $err];
}
if (!$files) {
    back('Choose at least one photo.');
}
if (count($files) > $maxFiles) {
    back("You can upload up to $maxFiles photos at a time.");
}

$visitor = find_visitor();

// Per-visitor hourly limit (stops one person flooding the screen).
if ($visitor) {
    $st = db()->prepare('SELECT COUNT(*) FROM photos WHERE visitor_id = ? AND created_at > (NOW() - INTERVAL 1 HOUR)');
    $st->execute([$visitor['id']]);
    if ((int) $st->fetchColumn() + count($files) > $hourly) {
        back("That would go over the limit of $hourly photos per hour. Please try again later.");
    }
}

// 1. Validate + re-encode every file BEFORE touching the database.
$done = [];       // successfully processed: [filename, w, h, bytes]
$problems = [];
foreach ($files as $idx => $f) {
    $label = 'Photo ' . ($idx + 1);
    if ($f['err'] === UPLOAD_ERR_INI_SIZE || $f['err'] === UPLOAD_ERR_FORM_SIZE) {
        $problems[] = "$label is larger than the server allows.";
        continue;
    }
    if ($f['err'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp'])) {
        $problems[] = "$label did not upload properly.";
        continue;
    }
    $check = check_image_file($f['tmp'], $maxBytes);
    if (!$check['ok']) {
        $problems[] = "$label: " . $check['error'];
        continue;
    }
    $filename = bin2hex(random_bytes(16)) . '.jpg';   // random: no collisions, no path tricks
    $out = process_image($f['tmp'], $check['mime'], photo_dir() . '/' . $filename);
    if ($out === null) {
        $problems[] = "$label could not be processed.";
        continue;
    }
    $done[] = [$filename, $out['width'], $out['height'], $out['bytes']];
}

if (!$done) {
    back(implode(' ', $problems));
}

// 2. Create or update the visitor.
try {
    if ($visitor) {
        db()->prepare('UPDATE visitors SET name = ?, last_seen_at = NOW() WHERE id = ?')->execute([$name, $visitor['id']]);
        $visitorId = (int) $visitor['id'];
    } else {
        $visitorId = (int) create_visitor($name)['id'];
    }

    // 3. Publish all rows under a lock so ids become visible in order.
    //    Without it, upload A could get id 10, upload B id 11 and commit first;
    //    a screen that already saw 11 would never play 10.
    $pdo = db();
    $got = (int) $pdo->query("SELECT GET_LOCK('photo_publish', 5)")->fetchColumn();
    if ($got !== 1) {
        throw new RuntimeException('busy');
    }
    try {
        $pdo->beginTransaction();
        $ins = $pdo->prepare('INSERT INTO photos (visitor_id, filename, width, height, bytes, consent_at) VALUES (?,?,?,?,?, NOW())');
        foreach ($done as $d) {
            $ins->execute([$visitorId, $d[0], $d[1], $d[2], $d[3]]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    } finally {
        $pdo->query("SELECT RELEASE_LOCK('photo_publish')");
    }
} catch (Throwable $e) {
    foreach ($done as $d) {            // do not leave orphan files behind
        @unlink(photo_dir() . '/' . $d[0]);
    }
    error_log('upload failed: ' . $e->getMessage());
    back('The server was busy. Nothing was saved, please try again.');
}

if ($problems) {
    flash('warn', 'Some photos were skipped: ' . implode(' ', $problems));
}
header('Location: thanks.php?n=' . count($done));
