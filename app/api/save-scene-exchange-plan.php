<?php
require_once __DIR__ . '/../src/bootstrap.php';
require_action_auth();
Repository::ensureExchangeTables();

$data = read_json_body();
$sceneId = (int)($data['scene_id'] ?? Repository::getCurrentSceneId());
if ($sceneId <= 0) { json_response(['ok' => false, 'error' => 'scene_id is required'], 422); }

$parentRecipe = Repository::findRecipeBySlugOrId($data['parent_scene_recipe_id'] ?? $data['parent_scene_recipe_slug'] ?? null);
$exchanges = $data['exchanges'] ?? [];
if (!is_array($exchanges) || !$exchanges) { json_response(['ok' => false, 'error' => 'exchanges array is required'], 422); }

$planId = Repository::saveSceneExchangePlan(
    $sceneId,
    $parentRecipe ? (int)$parentRecipe['id'] : null,
    trim((string)($data['label'] ?? 'GPT exchange plan ' . gmdate('Y-m-d H:i'))),
    $exchanges,
    'gpt',
    isset($data['notes']) ? (string)$data['notes'] : null,
    (bool)($data['make_current'] ?? true),
    isset($data['source_prompt']) ? (string)$data['source_prompt'] : null
);

json_response(['ok' => true, 'exchange_plan_id' => $planId, 'exchange_count' => count($exchanges)]);
