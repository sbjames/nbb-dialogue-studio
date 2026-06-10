<?php
require_once __DIR__ . '/../src/bootstrap.php';
require_action_auth();
$sceneId = (int)($_GET['scene_id'] ?? Repository::getCurrentSceneId());
if ($sceneId <= 0) {
    json_response(['ok' => false, 'error' => 'scene_id is required'], 422);
}
json_response(['ok' => true, 'scene_id' => $sceneId, 'previews' => Repository::recipePreviews($sceneId, 50)]);
