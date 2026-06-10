<?php
require_once __DIR__ . '/../src/bootstrap.php';
require_action_auth();
$data = read_json_body();
$sceneId = (int)($data['scene_id'] ?? Repository::getCurrentSceneId());
$previews = $data['previews'] ?? [];
if ($sceneId <= 0) { json_response(['ok' => false, 'error' => 'scene_id is required'], 422); }
if (!is_array($previews) || !$previews) { json_response(['ok' => false, 'error' => 'previews array is required'], 422); }
$ids = [];
foreach ($previews as $preview) {
    if (is_array($preview)) {
        $ids[] = Repository::saveRecipePreview($sceneId, $preview);
    }
}
json_response(['ok' => true, 'saved_preview_ids' => $ids, 'saved_count' => count($ids)]);
