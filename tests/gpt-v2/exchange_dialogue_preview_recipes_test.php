<?php
declare(strict_types=1);

require_once __DIR__ . '/test_helpers.php';

$database = read_repo_file('app/src/AiRuntime/Database.php');
$migration = read_repo_file('database/migrations/2026_06_16_create_ai_runtime_tables.sql');
$planner = read_repo_file('app/src/AiRuntime/PlannerService.php');
$repository = read_repo_file('app/src/Repository.php');
$operation = read_repo_file('app/src/AiRuntime/Operations/RepositoryOperation.php');

assert_contains($database, "'workflow.exchange_dialogue_previews'", 'Runtime seeds exchange recipe dialogue preview workflow');
assert_contains($database, "'exchange.dialogue.preview_recipes'", 'Runtime seeds dedicated exchange recipe dialogue preview intent');
assert_contains($database, "'preview dialogue for each exchange recipe'", 'Runtime preview intent includes natural example phrase');
assert_contains($database, 'If no exchange_recipes are returned for that exchange, create 2-4 unsaved exchange recipe options first', 'Runtime preview workflow can work before exchange recipes have been saved');
assert_contains($database, "'exchange.dialogue.current_scene', 31)", 'Preview intent defaults to current scene exchange packet and outranks read/recipe intents');
assert_contains($database, "'workflow.exchange_dialogue_previews']", 'Preview intent requires the preview workflow instruction');
assert_contains($database, "'format.exchange_recipes', 'workflow.exchange_dialogue_previews'", 'Exchange workflow bundle includes recipe and preview instructions');

assert_contains($migration, "'workflow.exchange_dialogue_previews'", 'Migration seeds exchange recipe dialogue preview workflow');
assert_contains($migration, "'exchange.dialogue.preview_recipes'", 'Migration seeds dedicated preview intent');
assert_contains($migration, '"workflow.exchange_dialogue_previews"', 'Migration attaches preview workflow to context bundle and intent');
assert_contains($migration, 'If no exchange_recipes are returned for that exchange, create 2-4 unsaved exchange recipe options first', 'Migration preserves unsaved recipe fallback');

assert_contains($planner, "exchange.dialogue.preview_recipes", 'Planner routes exchange recipe dialogue preview prompts');
assert_contains($planner, "next exchang(?:e)?", 'Planner tolerates next-exchange typo wording');
assert_contains($planner, "Generate previews in chat only; do not save.", 'Planner tells GPT to preview without saving');
assert_contains($planner, "preview|previews|variant|variants|option|options", 'Planner detects preview/variant wording');

assert_contains($repository, 'exchangeRecipeListMap', 'Repository can return all saved exchange recipes per exchange');
assert_contains($repository, 'focused_exchange_recipes', 'Focused exchange packet exposes all recipe choices additively');
assert_contains($operation, "'exchange_recipes' => array_map", 'Current scene exchange packet exposes all recipe choices additively');
assert_contains($operation, 'for exchange recipe dialogue previews', 'Current scene exchange packet hints that previews should use this operation');

pass('gpt-v2 exchange recipe dialogue previews');
