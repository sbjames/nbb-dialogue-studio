<?php
require_once __DIR__ . '/../src/bootstrap.php';
require_action_auth();
Repository::ensureExchangeTables();

$data = read_json_body();
$sceneId = (int)($data['scene_id'] ?? Repository::getCurrentSceneId());
if ($sceneId <= 0) { json_response(['ok' => false, 'error' => 'scene_id is required'], 422); }

$dialogueVersionId = Repository::compileExchangesToDialogue(
    $sceneId,
    isset($data['exchange_plan_id']) || isset($data['plan_id']) ? (int)($data['exchange_plan_id'] ?? $data['plan_id']) : null,
    trim((string)($data['label'] ?? $data['version_label'] ?? 'Compiled exchanges ' . gmdate('Y-m-d H:i'))),
    'gpt',
    isset($data['notes']) ? (string)$data['notes'] : null
);

json_response(['ok' => true, 'dialogue_version_id' => $dialogueVersionId]);
