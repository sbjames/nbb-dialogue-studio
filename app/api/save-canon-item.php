<?php
require_once __DIR__ . '/../src/bootstrap.php';
require_action_auth();
Repository::ensureRevisionTables();
$data = read_json_body();
$key = trim((string)($data['key'] ?? $data['item_key'] ?? ''));
$value = trim((string)($data['value'] ?? $data['item_value'] ?? ''));
if ($key === '' || $value === '') { json_response(['ok' => false, 'error' => 'key and value are required'], 422); }
$status = (string)($data['status'] ?? 'experimental');
$allowed = ['active','experimental','deprecated','locked','scene_specific','arc_future','contradiction'];
if (!in_array($status, $allowed, true)) { $status = 'experimental'; }
$stmt = db()->prepare('INSERT INTO canon_items (entity_type, entity_id, entity_name, item_key, item_value, status, scene_id, source_label, priority) VALUES (?,?,?,?,?,?,?,?,?)');
$stmt->execute([
    (string)($data['entity_type'] ?? 'project'),
    isset($data['entity_id']) ? (int)$data['entity_id'] : null,
    (string)($data['entity_name'] ?? ''),
    $key,
    $value,
    $status,
    isset($data['scene_id']) ? (int)$data['scene_id'] : null,
    (string)($data['source_label'] ?? 'gpt'),
    (int)($data['priority'] ?? 5),
]);
$id = (int)db()->lastInsertId();
Repository::logRevision('canon_items', $id, 'create', null, Repository::snapshotRecord('canon_items', $id), 'gpt', 'save-canon-item');
json_response(['ok' => true, 'canon_item_id' => $id, 'status' => $status]);
