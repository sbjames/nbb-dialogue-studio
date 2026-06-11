<?php
require_once __DIR__ . '/../src/bootstrap.php';
require_action_auth();
Repository::ensureExchangeTables();

$data = read_json_body();
$exchangeId = (int)($data['exchange_id'] ?? 0);
if ($exchangeId <= 0) {
    $sceneId = (int)($data['scene_id'] ?? Repository::getCurrentSceneId());
    $order = (int)($data['exchange_order'] ?? $data['order'] ?? 0);
    $exchange = ($sceneId > 0 && $order > 0) ? Repository::findExchangeBySceneOrder($sceneId, $order) : null;
    $exchangeId = $exchange ? (int)$exchange['id'] : 0;
}
if ($exchangeId <= 0) { json_response(['ok' => false, 'error' => 'exchange_id or scene_id plus exchange_order is required'], 422); }

$lines = $data['lines'] ?? [];
if (!is_array($lines) || !$lines) { json_response(['ok' => false, 'error' => 'lines array is required'], 422); }

$versionId = Repository::saveExchangeDialogue(
    $exchangeId,
    trim((string)($data['label'] ?? $data['version_label'] ?? 'GPT exchange draft ' . gmdate('Y-m-d H:i'))),
    $lines,
    'gpt',
    isset($data['notes']) ? (string)$data['notes'] : null,
    (bool)($data['make_current'] ?? true),
    isset($data['source_prompt']) ? (string)$data['source_prompt'] : null
);

json_response(['ok' => true, 'exchange_dialogue_version_id' => $versionId, 'line_count' => count($lines)]);
