<?php
require_once __DIR__ . '/../src/bootstrap.php';
require_action_auth();
$data = read_json_body();
$sceneId = (int)($data['scene_id'] ?? Repository::getCurrentSceneId());
if ($sceneId <= 0) { json_response(['ok' => false, 'error' => 'scene_id is required'], 422); }
$recipe = Repository::findRecipeBySlugOrId($data['recipe_id'] ?? $data['recipe_slug'] ?? null);
$label = trim((string)($data['label'] ?? $data['version_label'] ?? 'GPT draft ' . gmdate('Y-m-d H:i')));
$lines = $data['lines'] ?? [];
if (!is_array($lines) || !$lines) { json_response(['ok' => false, 'error' => 'lines array is required'], 422); }
$versionId = Repository::saveDialogueVersion(
    $sceneId,
    $recipe ? (int)$recipe['id'] : null,
    $label,
    $lines,
    'gpt',
    isset($data['notes']) ? (string)$data['notes'] : null,
    (bool)($data['make_current'] ?? true),
    isset($data['source_prompt']) ? (string)$data['source_prompt'] : null
);
json_response(['ok' => true, 'dialogue_version_id' => $versionId, 'line_count' => count($lines)]);
