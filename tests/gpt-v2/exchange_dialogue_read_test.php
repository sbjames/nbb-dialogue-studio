<?php
declare(strict_types=1);

require_once __DIR__ . '/test_helpers.php';

$database = read_repo_file('app/src/AiRuntime/Database.php');
$planner = read_repo_file('app/src/AiRuntime/PlannerService.php');
$handler = read_repo_file('app/src/AiRuntime/Operations/RepositoryOperation.php');
$migration = read_repo_file('database/migrations/2026_06_16_create_ai_runtime_tables.sql');

assert_contains($database, 'exchange.dialogue.read', 'Runtime seeds dedicated exchange dialogue read intent');
assert_contains($database, 'exchange.dialogue.current_scene', 'Runtime seeds current scene exchange dialogue operation');
assert_contains($database, 'Get the current exchange plan for a scene plus current saved dialogue for every exchange in order.', 'Runtime operation describes all-exchange read packet');
assert_contains($database, "'exchange.dialogue.current_scene','exchange.packet.get'", 'Read intent allows all-exchange read operation');

assert_contains($planner, "exchange.dialogue.read", 'Planner recognizes exchange dialogue read intent');
assert_contains($planner, "get|show|list|return|fetch|pull|extract|give", 'Planner matches read verbs for exchange dialogue');
assert_contains($planner, "dialogue|dialog|lines)\\b.*\\bexchanges", 'Planner matches dialogue-before-exchanges read prompts');
assert_contains($planner, "current saved dialogue|saved exchange dialogue|current exchange plan", 'Planner matches current saved exchange dialogue phrases');
assert_contains($planner, "No context pack is needed for this read-only exchange dialogue request.", 'Planner directs read requests straight to the exchange read operation');
assert_contains($database, "], null, ['exchange.dialogue.current_scene','exchange.packet.get'], 'exchange.dialogue.current_scene', 32)", 'Read intent executes the current-scene exchange operation without a context pack');

assert_contains($handler, "'exchange.dialogue.current_scene' => \$this->currentSceneExchangeDialogue(\$payload)", 'Repository handler routes current scene exchange dialogue operation');
assert_contains($handler, 'currentSceneExchangeDialogue', 'Repository handler implements current scene exchange dialogue packet');
assert_contains($handler, 'Do not fall back to scene dialogue versions such as Exchange 1 Only.', 'Repository operation warns against Exchange 1 Only fallback');
assert_contains($handler, "'original_beats'", 'Exchange recipe readback includes original structural beats');
assert_contains($handler, "'exchange_beat_id'", 'Exchange dialogue readback includes canonical beat identity');
assert_contains($handler, "'beat_label'", 'Exchange dialogue readback retains the canonical beat label field');

assert_contains($migration, 'exchange.dialogue.current_scene', 'Migration seeds current scene exchange dialogue operation');
assert_contains($migration, 'exchange.dialogue.read', 'Migration seeds exchange dialogue read intent');

pass('gpt-v2 exchange dialogue read contract');
