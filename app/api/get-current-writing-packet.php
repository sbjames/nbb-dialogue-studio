<?php
require_once __DIR__ . '/../src/bootstrap.php';
require_action_auth();
$sceneId = Repository::getCurrentSceneId();
if (!$sceneId) {
    json_response(['ok' => false, 'error' => 'No active scene is set.'], 404);
}
$mode = (string)($_GET['mode'] ?? 'thin');
json_response(Repository::buildWritingPacket($sceneId, $mode));
