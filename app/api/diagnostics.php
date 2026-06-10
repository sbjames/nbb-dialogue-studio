<?php
require_once __DIR__ . '/../src/bootstrap.php';
require_action_auth();
$checks = [];
try {
    $checks['database'] = row('SELECT 1 AS ok') ? 'ok' : 'failed';
    $checks['scene_count'] = count(Repository::getAllScenes());
    $checks['character_count'] = count(Repository::getAllCharacters());
    $checks['recipe_count'] = count(Repository::getAllRecipes(true));
    $checks['active_scene_id'] = Repository::getCurrentSceneId();
    $checks['base_url'] = setting('base_url', '');
    json_response(['ok' => true, 'checks' => $checks]);
} catch (Throwable $e) {
    json_response(['ok' => false, 'error' => $e->getMessage(), 'checks' => $checks], 500);
}
