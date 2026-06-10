<?php
require_once __DIR__ . '/../src/bootstrap.php';
require_action_auth();
Repository::ensureRevisionTables();
$data = read_json_body();
$title = trim((string)($data['title'] ?? ''));
$body = trim((string)($data['body'] ?? ''));
if ($title === '' || $body === '') { json_response(['ok' => false, 'error' => 'title and body are required'], 422); }
$status = (string)($data['status'] ?? 'experimental');
$allowed = ['active','experimental','deprecated','locked','scene_specific','arc_future','contradiction'];
if (!in_array($status, $allowed, true)) { $status = 'experimental'; }
$stmt = db()->prepare('INSERT INTO context_items (item_type, title, body, status, tags, scene_id, character_id, source_label) VALUES (?,?,?,?,?,?,?,?)');
$stmt->execute([
    (string)($data['type'] ?? $data['item_type'] ?? 'note'),
    $title,
    $body,
    $status,
    (string)($data['tags'] ?? ''),
    isset($data['scene_id']) ? (int)$data['scene_id'] : null,
    isset($data['character_id']) ? (int)$data['character_id'] : null,
    (string)($data['source_label'] ?? 'gpt'),
]);
$id = (int)db()->lastInsertId();
Repository::logRevision('context_items', $id, 'create', null, Repository::snapshotRecord('context_items', $id), 'gpt', 'save-text-blob');
json_response(['ok' => true, 'context_item_id' => $id, 'status' => $status]);
