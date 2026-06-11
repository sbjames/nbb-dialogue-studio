<?php
require_once __DIR__ . '/../src/bootstrap.php';
require_action_auth();
Repository::ensureExchangeTables();

$data = read_json_body();
$recipes = $data['recipes'] ?? null;
if ($recipes === null && isset($data['recipe']) && is_array($data['recipe'])) {
    $recipes = [$data['recipe']];
}
if (!is_array($recipes) || !$recipes) { json_response(['ok' => false, 'error' => 'recipes array is required'], 422); }

$ids = [];
foreach ($recipes as $recipe) {
    if (!is_array($recipe)) {
        continue;
    }
    $exchangeId = (int)($recipe['exchange_id'] ?? $data['exchange_id'] ?? 0);
    if ($exchangeId <= 0) {
        $sceneId = (int)($recipe['scene_id'] ?? $data['scene_id'] ?? Repository::getCurrentSceneId());
        $order = (int)($recipe['exchange_order'] ?? $recipe['order'] ?? $data['exchange_order'] ?? $data['order'] ?? 0);
        $exchange = ($sceneId > 0 && $order > 0) ? Repository::findExchangeBySceneOrder($sceneId, $order) : null;
        $exchangeId = $exchange ? (int)$exchange['id'] : 0;
    }
    if ($exchangeId > 0) {
        $ids[] = Repository::saveExchangeRecipe($exchangeId, $recipe, 'gpt', (bool)($recipe['make_current'] ?? $data['make_current'] ?? true));
    }
}

json_response(['ok' => true, 'saved_exchange_recipe_ids' => $ids, 'saved_count' => count($ids)]);
