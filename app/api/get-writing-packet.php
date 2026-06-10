<?php
require_once __DIR__ . '/../src/bootstrap.php';
require_action_auth();
$sceneId = (int)($_GET['scene_id'] ?? 0);
if ($sceneId <= 0) {
    json_response(['ok' => false, 'error' => 'scene_id is required'], 422);
}
$mode = (string)($_GET['mode'] ?? 'thin');
json_response(Repository::buildWritingPacket($sceneId, $mode));
