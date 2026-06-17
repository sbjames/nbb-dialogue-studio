<?php
declare(strict_types=1);

require_once __DIR__ . '/test_helpers.php';

function assert_matches(string $haystack, string $pattern, string $message): void
{
    if (!preg_match($pattern, $haystack)) {
        fwrite(STDERR, "Assertion failed: {$message}\nMissing pattern: {$pattern}\n");
        exit(1);
    }
}

function assert_count_exact(string $haystack, string $needle, int $expected, string $message): void
{
    $actual = substr_count($haystack, $needle);
    if ($actual !== $expected) {
        fwrite(STDERR, "Assertion failed: {$message}\nExpected {$expected}, got {$actual} for: {$needle}\n");
        exit(1);
    }
}

$database = read_repo_file('app/src/AiRuntime/Database.php');
$planner = read_repo_file('app/src/AiRuntime/PlannerService.php');
$handler = read_repo_file('app/src/AiRuntime/Operations/RepositoryOperation.php');
$repository = read_repo_file('app/src/Repository.php');
$migration = read_repo_file('database/migrations/2026_06_16_create_ai_runtime_tables.sql');
$instructions = read_repo_file('custom-gpt-v2/gpt-builder-instructions.md');
$schema = read_repo_file('custom-gpt-v2/openapi.actions.yaml');

$readOperations = [
    'story.outline.get',
    'story.scene.packet.get',
    'story.continuity.get',
    'story.generations.list',
];
$writeOperations = [
    'story.scene_card.save',
    'story.scene.move',
    'story.generation.save',
];
$allOperations = array_merge($readOperations, $writeOperations);

foreach ($allOperations as $operationKey) {
    assert_contains($database, $operationKey, "Runtime seeds {$operationKey}");
    assert_contains($migration, $operationKey, "Migration seeds {$operationKey}");
    assert_contains($handler, $operationKey, "Repository operation handles {$operationKey}");
}

foreach ($writeOperations as $operationKey) {
    assert_matches($database, '/' . preg_quote($operationKey, '/') . '[\s\S]{0,12000}false, true, \'before_write\'\)/', "{$operationKey} requires runtime write confirmation");
    assert_matches($migration, '/' . preg_quote($operationKey, '/') . '[\s\S]{0,12000}0, 1, \'before_write\'/', "{$operationKey} requires migration write confirmation");
}

foreach ([
    'story',
    'workflow.story_engine',
    'format.story_engine',
    'story.planning.context',
    'story.outline',
    'story.scene.plan',
    'story.scene.move',
    'story.continuity.review',
    'story.generation.manage',
] as $seedKey) {
    assert_contains($database, $seedKey, "Runtime seeds {$seedKey}");
    assert_contains($migration, $seedKey, "Migration seeds {$seedKey}");
}

foreach ([
    'story.outline',
    'story.scene.plan',
    'story.scene.move',
    'story.continuity.review',
    'story.generation.manage',
    'Fetch the story planning context',
    'Call executeOperation with story.outline.get',
    'conversation_summary',
    'approved_operation_key',
    'story\\.scene_card\\.save',
] as $plannerPhrase) {
    assert_contains($planner, $plannerPhrase, "Planner supports story routing: {$plannerPhrase}");
}

foreach ([
    'storyScenePacket',
    'storyContinuityPacket',
    'moveStoryScene',
    'storyOrderKeyBetween',
    'canonPacket',
    'contextItemPacket',
] as $repositoryMethod) {
    assert_contains($repository, $repositoryMethod, "Repository exposes {$repositoryMethod}");
}

assert_count_exact($migration, "SELECT id, 'story.outline'", 1, 'Migration seeds story.outline only once so default operation is preserved');
assert_contains($instructions, 'story planning request, outline request', 'Static GPT bootloader includes story/outline in the required loop');
assert_contains($instructions, 'conversation_summary', 'Static GPT bootloader tells GPT to pass recent context for vague saves');
assert_contains($instructions, 'payload.scene_id', 'Static GPT bootloader tells GPT to use executeOperation payload fields');
assert_not_contains($instructions, 'Story Engine Workflow', 'Static GPT bootloader does not duplicate detailed story workflow');
assert_not_contains($schema, '/api/story', 'OpenAPI does not add separate story endpoints');
assert_contains($schema, 'operationId: executeOperation', 'Story tools remain behind the stable executeOperation action');
assert_contains($schema, 'payload:', 'executeOperation exposes payload for story operation arguments');
assert_contains($schema, 'arguments:', 'executeOperation accepts arguments alias for story operation arguments');
foreach ([
    'scene_id',
    'scene_type',
    'structural_beat',
    'scene_purpose',
    'opposing_force',
    'dramatic_question',
    'thematic_question',
    'entry_state',
    'exit_state',
    'value_start',
    'value_end',
    'value_shift',
    'objective',
    'obstacle',
    'stakes',
    'pressure',
    'emotional_core',
    'inciting_incident',
    'progressive_complication',
    'crisis_question',
    'climax_choice',
    'resolution',
    'urgency',
    'public_witnesses',
    'evidence_object',
    'deadline',
    'song_trigger',
    'song_type',
    'song_function',
    'motifs_json',
    'setup_payoff_json',
    'gpt_brief',
    'notes',
    'status',
] as $fallbackField) {
    assert_contains($schema, $fallbackField . ':', "executeOperation exposes top-level {$fallbackField} fallback for story operation arguments");
}
assert_contains($schema, 'active is normalized to drafting', 'OpenAPI warns GPT that active story-card status is normalized');
assert_contains($repository, "'active' => 'drafting'", 'Repository normalizes active story-card status to drafting');
assert_contains($repository, "'deprecated' => 'cut'", 'Repository normalizes deprecated story-card status to cut');
assert_contains($repository, "'notes' => compact_text((string)(\$card['notes'] ?? ''), \$mode === 'deep' ? 900 : 450)", 'Story scene packets expose compact notes outside deep mode');

pass('gpt-v2 story runtime contract');
