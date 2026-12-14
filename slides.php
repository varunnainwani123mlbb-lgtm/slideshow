<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/src/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$after   = max(0, (int) ($_GET['after'] ?? 0));
$ambient = !empty($_GET['ambient']);
$pdo     = db();

function photo_item(array $r): array
{
    return ['id' => (int) $r['id'], 'url' => 'uploads/' . $r['filename']];
}

$out = ['last_id' => $after, 'events' => [], 'ambient' => []];

if ($after === 0) {
    // A freshly opened screen does not replay history; it starts from "now".
    $out['last_id'] = (int) $pdo->query('SELECT COALESCE(MAX(id),0) FROM photos')->fetchColumn();
} else {
    $st = $pdo->prepare(
        'SELECT p.id, p.filename, p.visitor_id, v.name
           FROM photos p JOIN visitors v ON v.id = p.visitor_id
          WHERE p.id > ? ORDER BY p.id LIMIT 60'
    );
    $st->execute([$after]);
    $groups = [];
    foreach ($st->fetchAll() as $r) {
        $out['last_id'] = max($out['last_id'], (int) $r['id']);
        $groups[$r['visitor_id']]['name'] = $r['name'];
        $groups[$r['visitor_id']]['items'][] = $r;
    }
    $prev = $pdo->prepare(
        'SELECT id, filename FROM photos WHERE visitor_id = ? AND id < ? ORDER BY id DESC LIMIT 8'
    );
    foreach ($groups as $vid => $g) {
        $firstNew = (int) $g['items'][0]['id'];
        $prev->execute([$vid, $firstNew]);
        $previous = array_map('photo_item', $prev->fetchAll());
        $out['events'][] = [
            'name'      => $g['name'],
            'returning' => count($previous) > 0,
            'items'     => array_map('photo_item', $g['items']),
            'previous'  => $previous,
        ];
    }
}

if ($ambient) {
    $hours = env_int('AMBIENT_HOURS', 24);
    if ($hours > 0) {
        $st = $pdo->prepare(
            'SELECT p.id, p.filename, v.name FROM photos p JOIN visitors v ON v.id = p.visitor_id
              WHERE p.created_at > (NOW() - INTERVAL ? HOUR) ORDER BY RAND() LIMIT 40'
        );
        $st->execute([$hours]);
        foreach ($st->fetchAll() as $r) {
            $out['ambient'][] = photo_item($r) + ['name' => $r['name']];
        }
    }
}

echo json_encode($out, JSON_UNESCAPED_SLASHES);
