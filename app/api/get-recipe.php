<?php
require_once __DIR__ . '/../src/bootstrap.php';
require_action_auth();
$slug = (string)($_GET['recipe_slug'] ?? $_GET['id'] ?? '');
$recipe = Repository::findRecipeBySlugOrId($slug);
if (!$recipe) {
    json_response(['ok' => false, 'error' => 'Recipe not found'], 404);
}
$recipe['abstract_beats'] = json_decode((string)$recipe['abstract_beats_json'], true) ?: [];
unset($recipe['abstract_beats_json']);
json_response(['ok' => true, 'recipe' => $recipe]);
