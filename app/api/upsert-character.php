<?php
require_once __DIR__ . '/../src/bootstrap.php';
require_action_auth();
Repository::ensureRevisionTables();
$data = read_json_body();
$name = trim((string)($data['name'] ?? ''));
if ($name === '') { json_response(['ok' => false, 'error' => 'name is required'], 422); }
$slug = trim((string)($data['slug'] ?? '')) ?: slugify($name);
$status = (string)($data['status'] ?? 'active');
$beforeRow = row('SELECT id FROM characters WHERE slug = ?', [$slug]);
$beforeId = $beforeRow ? (int)$beforeRow['id'] : 0;
$before = $beforeId > 0 ? Repository::snapshotRecord('characters', $beforeId) : null;
$stmt = db()->prepare('INSERT INTO characters (slug, name, archetype, core_identity, current_want, current_fear, current_state, arc_notes, voice_notes, do_not_write, status) VALUES (?,?,?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE name=VALUES(name), archetype=VALUES(archetype), core_identity=VALUES(core_identity), current_want=VALUES(current_want), current_fear=VALUES(current_fear), current_state=VALUES(current_state), arc_notes=VALUES(arc_notes), voice_notes=VALUES(voice_notes), do_not_write=VALUES(do_not_write), status=VALUES(status)');
$stmt->execute([
    $slug,
    $name,
    (string)($data['archetype'] ?? ''),
    (string)($data['core_identity'] ?? ''),
    (string)($data['current_want'] ?? ''),
    (string)($data['current_fear'] ?? ''),
    (string)($data['current_state'] ?? ''),
    (string)($data['arc_notes'] ?? ''),
    (string)($data['voice_notes'] ?? ''),
    (string)($data['do_not_write'] ?? ''),
    in_array($status, ['active','experimental','deprecated','locked'], true) ? $status : 'active',
]);
$character = row('SELECT * FROM characters WHERE slug = ?', [$slug]);
if ($character) {
    Repository::logRevision('characters', (int)$character['id'], $before ? 'update' : 'create', $before, Repository::snapshotRecord('characters', (int)$character['id']), 'gpt', 'upsert-character');
}
json_response(['ok' => true, 'character' => $character]);
