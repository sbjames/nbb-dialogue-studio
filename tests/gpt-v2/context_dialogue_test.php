<?php
declare(strict_types=1);

require_once __DIR__ . '/test_helpers.php';

$resolver = read_repo_file('app/src/AiRuntime/ContextResolver.php');
$contextRepo = read_repo_file('app/src/AiRuntime/ContextRepository.php');

assert_contains($resolver, "dialogue.generation.context", 'Resolver handles dialogue generation context');
assert_contains($resolver, "MISSING_SCENE_ID", 'Resolver requires exact scene_id for dialogue packs');
assert_contains($resolver, "selectorsFromPlan", 'Resolver recovers selectors from the saved planner result');
assert_contains($resolver, "ai_request_plans", 'Resolver can use request_id to recover planner selectors');
assert_contains(read_repo_file('app/src/AiRuntime/Database.php'), "dialogue.rules.context", 'Runtime has dialogue rules context that does not require scene_id');
assert_contains(read_repo_file('app/src/AiRuntime/Database.php'), "'scene_selector_required' => false", 'Dialogue rules context explicitly marks scene selector optional');
assert_contains($resolver, "deep_canon", 'Resolver explicitly excludes deep canon');
assert_contains($resolver, "unrelated_scenes", 'Resolver explicitly excludes unrelated scenes');
assert_contains($resolver, "raw_table_exports", 'Resolver explicitly excludes raw table exports');

assert_contains($contextRepo, "sceneCharacters", 'Context repository returns scene-scoped characters');
assert_contains($contextRepo, "continuity", 'Context repository returns continuity facts');
assert_contains($contextRepo, "scopedContextItems", 'Context repository returns scoped context items');
assert_not_contains($contextRepo, "SELECT * FROM canon_items WHERE 1", 'Context repository does not dump all canon');

pass('gpt-v2 dialogue context contract');
