<?php
require_once __DIR__ . '/../src/bootstrap.php';
require_action_auth();
Repository::ensureRevisionTables();
$data = read_json_body();
$title = trim((string)($data['title'] ?? ''));
if ($title === '') { json_response(['ok' => false, 'error' => 'title is required'], 422); }
$slug = trim((string)($data['slug'] ?? '')) ?: slugify($title);
$beforeRow = row('SELECT id FROM recipes WHERE slug = ?', [$slug]);
$beforeId = $beforeRow ? (int)$beforeRow['id'] : 0;
$before = $beforeId > 0 ? Repository::snapshotRecord('recipes', $beforeId) : null;
$beats = $data['abstract_beats'] ?? [];
if (is_string($beats)) {
    $beats = array_values(array_filter(array_map('trim', preg_split('/\r?\n/', $beats) ?: [])));
}
$stmt = db()->prepare('INSERT INTO recipes (slug, title, category, summary, abstract_beats_json, pressure_type, fit_notes, risk_notes, is_active) VALUES (?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE title=VALUES(title), category=VALUES(category), summary=VALUES(summary), abstract_beats_json=VALUES(abstract_beats_json), pressure_type=VALUES(pressure_type), fit_notes=VALUES(fit_notes), risk_notes=VALUES(risk_notes), is_active=VALUES(is_active)');
$stmt->execute([
    $slug,
    $title,
    (string)($data['category'] ?? 'dialogue_pressure'),
    (string)($data['summary'] ?? ''),
    json_encode(is_array($beats) ? $beats : [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
    (string)($data['pressure_type'] ?? ''),
    (string)($data['fit_notes'] ?? ''),
    (string)($data['risk_notes'] ?? ''),
    !empty($data['is_active']) ? 1 : 0,
]);
$recipe = row('SELECT * FROM recipes WHERE slug = ?', [$slug]);
if ($recipe) {
    Repository::logRevision('recipes', (int)$recipe['id'], $before ? 'update' : 'create', $before, Repository::snapshotRecord('recipes', (int)$recipe['id']), 'gpt', 'upsert-recipe');
}
json_response(['ok' => true, 'recipe' => $recipe]);
