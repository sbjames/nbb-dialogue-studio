<?php
require_once __DIR__ . '/../src/bootstrap.php';
require_action_auth();
json_response([
    'ok' => true,
    'service' => setting('site_name', 'NBB Dialogue Studio'),
    'time' => gmdate('c'),
    'active_scene_id' => Repository::getCurrentSceneId(),
]);
