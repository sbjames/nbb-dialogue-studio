<?php
declare(strict_types=1);

require_once __DIR__ . '/test_helpers.php';

$database = read_repo_file('app/src/AiRuntime/Database.php');
$handler = read_repo_file('app/src/AiRuntime/Operations/RepositoryOperation.php');
$instructions = read_repo_file('custom-gpt-v2/gpt-builder-instructions.md');
$migration = read_repo_file('database/migrations/2026_06_16_create_ai_runtime_tables.sql');

$expectedOperations = [
    'runtime.ping',
    'runtime.diagnostics',
    'writing.packet.current',
    'writing.packet.scene',
    'exchange.packet.get',
    'exchange.dialogue.current_scene',
    'recipe.list',
    'recipe.get',
    'recipe.previews.get',
    'recipe.previews.save',
    'exchange.plan.save',
    'exchange.recipes.save',
    'exchange.dialogue.save',
    'exchange.variable.save',
    'exchange.sequence.compile',
    'canon.item.save',
    'context.text_blob.save',
    'dialogue.line_lock.save',
    'character.upsert',
    'scene.upsert',
    'recipe.upsert',
];

foreach ($expectedOperations as $operationKey) {
    assert_contains($database, $operationKey, "Runtime seeds {$operationKey}");
    assert_contains($handler, $operationKey, "Repository operation handles {$operationKey}");
    assert_contains($migration, $operationKey, "Migration seeds {$operationKey}");
}

$routingPhrases = [
    'Recipe Lens',
    'Exchange planning',
    'Exchange recipes for the current scene or current exchange plan',
    'current saved dialogue for each exchange',
    'Focused exchange writing',
    'Continuity, contradictions',
    'save approved exchange dialogue with exchange.dialogue.save, not dialogue.save',
    'Write operations after explicit approval only',
];

foreach ($routingPhrases as $phrase) {
    assert_contains($database, $phrase, "Runtime database instructions include legacy workflow: {$phrase}");
}

assert_contains($database, 'workflow.action_routing', 'Runtime seeds action routing instruction');
assert_contains($database, 'workflow.operation_map', 'Runtime seeds operation map instruction');
assert_contains($database, 'exchange.dialogue.read', 'Runtime seeds exchange dialogue read intent');
assert_contains($database, 'exchange.recipes', 'Runtime seeds exchange recipes intent');
assert_contains($database, 'do not fall back to a scene dialogue version such as Exchange 1 Only', 'Runtime tells GPT not to use scene dialogue fallback for exchange dialogue');
assert_contains($database, 'use exchange.dialogue.current_scene so all exchanges and the current plan are available', 'Runtime routes all-exchange recipe work to the current scene exchange packet');
assert_contains($migration, 'workflow.action_routing', 'Migration seeds action routing instruction');
assert_contains($migration, 'workflow.operation_map', 'Migration seeds operation map instruction');
assert_contains($migration, 'exchange.dialogue.read', 'Migration seeds exchange dialogue read intent');
assert_contains($migration, 'exchange.recipes', 'Migration seeds exchange recipes intent');
assert_contains($migration, 'do not fall back to a scene dialogue version such as Exchange 1 Only', 'Migration seeds exchange dialogue fallback warning');
assert_contains($database, 'recipe.lens.context', 'Runtime seeds Recipe Lens context bundle');
assert_contains($database, 'exchange.workflow.context', 'Runtime seeds exchange workflow context bundle');
assert_contains($database, 'continuity.review.context', 'Runtime seeds continuity review context bundle');
assert_contains($migration, 'recipe.lens.context', 'Migration seeds Recipe Lens context bundle');
assert_contains($migration, 'exchange.workflow.context', 'Migration seeds exchange workflow context bundle');
assert_contains($migration, 'continuity.review.context', 'Migration seeds continuity review context bundle');
assert_contains($instructions, 'The current project rules, writing style, routing rules, save rules, and tool-use rules live in the database', 'Static instructions delegate legacy workflow to database');
assert_not_contains($instructions, 'Exchange planning:', 'Static instructions do not carry detailed old workflow routing');

pass('gpt-v2 legacy capability coverage');
