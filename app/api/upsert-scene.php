<?php
require_once __DIR__ . '/../src/bootstrap.php';
require_action_auth();
Repository::ensureRevisionTables();
Repository::ensureSceneOrderColumn();
$data = read_json_body();
$title = trim((string)($data['title'] ?? ''));
if ($title === '') { json_response(['ok' => false, 'error' => 'title is required'], 422); }
$slug = trim((string)($data['slug'] ?? '')) ?: slugify($title);
$status = (string)($data['status'] ?? 'active');
$beforeRow = row('SELECT id FROM scenes WHERE slug = ?', [$slug]);
$beforeId = $beforeRow ? (int)$beforeRow['id'] : 0;
$before = $beforeId > 0 ? Repository::snapshotRecord('scenes', $beforeId) : null;
$stmt = db()->prepare('INSERT INTO scenes (slug, title, sort_order, act_number, scene_number, location, summary, pressure, emotional_core, public_witnesses, evidence_object, deadline, exit_state, song_trigger, status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE title=VALUES(title), act_number=VALUES(act_number), scene_number=VALUES(scene_number), location=VALUES(location), summary=VALUES(summary), pressure=VALUES(pressure), emotional_core=VALUES(emotional_core), public_witnesses=VALUES(public_witnesses), evidence_object=VALUES(evidence_object), deadline=VALUES(deadline), exit_state=VALUES(exit_state), song_trigger=VALUES(song_trigger), status=VALUES(status)');
$stmt->execute([
    $slug,
    $title,
    Repository::nextSceneSortOrder(),
    isset($data['act_number']) ? (int)$data['act_number'] : null,
    isset($data['scene_number']) ? (float)$data['scene_number'] : null,
    (string)($data['location'] ?? ''),
    (string)($data['summary'] ?? ''),
    (string)($data['pressure'] ?? ''),
    (string)($data['emotional_core'] ?? ''),
    (string)($data['public_witnesses'] ?? ''),
    (string)($data['evidence_object'] ?? ''),
    (string)($data['deadline'] ?? ''),
    (string)($data['exit_state'] ?? ''),
    (string)($data['song_trigger'] ?? ''),
    in_array($status, ['active','experimental','deprecated','locked'], true) ? $status : 'active',
]);
$scene = row('SELECT * FROM scenes WHERE slug = ?', [$slug]);
if ($scene) {
    Repository::logRevision('scenes', (int)$scene['id'], $before ? 'update' : 'create', $before, Repository::snapshotRecord('scenes', (int)$scene['id']), 'gpt', 'upsert-scene');
}
if (!empty($data['make_active']) && $scene) { Repository::setCurrentSceneId((int)$scene['id']); }
json_response(['ok' => true, 'scene' => $scene]);
