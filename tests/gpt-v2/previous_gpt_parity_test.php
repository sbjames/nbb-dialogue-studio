<?php
declare(strict_types=1);

require_once __DIR__ . '/test_helpers.php';

$database = read_repo_file('app/src/AiRuntime/Database.php');
$migration = read_repo_file('database/migrations/2026_06_16_create_ai_runtime_tables.sql');
$planner = read_repo_file('app/src/AiRuntime/PlannerService.php');
$contextResolver = read_repo_file('app/src/AiRuntime/ContextResolver.php');
$instructions = read_repo_file('custom-gpt-v2/gpt-builder-instructions.md');

$requiredRuntimeRules = [
    'writing.adult_farce.boundaries',
    'Do not moralise or sanitize adult subject matter.',
    'Do not treat sex-positive adult farce as inherently shameful.',
    'writing.character.defaults',
    'Rex is not prudish.',
    'He objects to public staging, manipulation, and loss of dignity.',
    'Victor frames pressure as generosity and cruelty as social fun.',
    'The Card is mechanical, commercial, literal, or pre-recorded unless canon says otherwise.',
    'Deprecated items stay deprecated unless the user asks to reconsider them.',
    'workflow.punch_up',
    'Only rewrite the requested speakers, exchange, or line ranges.',
    'Maintain the pressure engine.',
    'Make Rex sharper without making him prudish or passive.',
    'Make Victor charming, not cartoonishly cruel.',
    'Keep Card lines mechanical or commercial unless canon changes.',
    'format.exchange_recipes',
    'starts, intensifies, complicates, reverses, delays, fulfills, transitions',
];

foreach ($requiredRuntimeRules as $ruleText) {
    assert_contains($database, $ruleText, "Runtime database preserves previous GPT rule: {$ruleText}");
    assert_contains($migration, $ruleText, "Migration preserves previous GPT rule: {$ruleText}");
}

assert_contains($database, "'exchange.recipes'", 'Runtime seeds a dedicated exchange.recipes planner intent');
assert_contains($database, "], 'exchange.dialogue.current_scene', 33)", 'Exchange recipes intent outranks exchange planning on capped planner confidence');
assert_contains($database, "'exchange.dialogue.current_scene'", 'Exchange recipes can fetch the current all-exchange packet');
assert_contains($database, "'dialogue.rules.read'", 'Runtime seeds a no-scene dialogue rules intent');
assert_contains($database, "'dialogue.rules.context'", 'Runtime seeds a no-scene dialogue rules context');
assert_contains($migration, "'dialogue.rules.read'", 'Migration seeds a no-scene dialogue rules intent');
assert_contains($migration, "'dialogue.rules.context'", 'Migration seeds a no-scene dialogue rules context');
assert_contains($planner, "exchange.recipes", 'Planner has deterministic exchange.recipes routing');
assert_contains($planner, "dialogue.rules.read", 'Planner has deterministic dialogue rules routing');
assert_contains($planner, "micro[- ]recipes", 'Planner detects micro-recipes wording');
assert_contains($planner, "generate|create|draft|show|make|tailor|revise", 'Planner detects exchange recipe creation verbs');
assert_contains($contextResolver, 'estimateTokens(mixed ...$parts)', 'Context token estimation tolerates missing optional scene context');

assert_contains($instructions, 'Action Failures', 'Static bootloader includes action failure guidance');
assert_contains($instructions, 'X-GPT-V2-Key', 'Static bootloader tells the user the v2 auth header name');
assert_contains($instructions, 'no `Bearer` prefix', 'Static bootloader prevents the old Bearer auth mistake');

pass('gpt-v2 previous GPT parity');
