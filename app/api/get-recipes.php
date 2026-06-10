<?php
require_once __DIR__ . '/../src/bootstrap.php';
require_action_auth();
$recipes = array_map(function ($recipe) {
    return [
        'id' => (int)$recipe['id'],
        'slug' => $recipe['slug'],
        'title' => $recipe['title'],
        'category' => $recipe['category'],
        'summary' => $recipe['summary'],
        'abstract_beats' => json_decode((string)$recipe['abstract_beats_json'], true) ?: [],
        'pressure_type' => $recipe['pressure_type'],
        'fit_notes' => $recipe['fit_notes'],
        'risk_notes' => $recipe['risk_notes'],
        'is_active' => (bool)$recipe['is_active'],
    ];
}, Repository::getAllRecipes(true));
json_response(['ok' => true, 'recipes' => $recipes]);
