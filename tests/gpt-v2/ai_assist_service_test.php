<?php
declare(strict_types=1);

require_once __DIR__ . '/test_helpers.php';
require_once repo_root() . '/app/src/bootstrap.php';
require_once repo_root() . '/app/src/Repository.php';

use App\AiAssist\AiAssistService;
use App\AiAssist\Database;
use App\AiAssist\PromptRepository;
use App\AiAssist\Providers\OpenAiCompatibleProvider;

Database::ensureSchema();
Repository::ensureExchangeTables();

function ai_assist_row_value(string $sql, array $params, string $key): string
{
    $row = row($sql, $params);
    if (!$row) {
        fwrite(STDERR, "Missing row for query: {$sql}\n");
        exit(1);
    }
    return (string)$row[$key];
}

function ai_assist_id(string $sql, array $params = []): int
{
    $row = row($sql, $params);
    if (!$row) {
        fwrite(STDERR, "Missing id for query: {$sql}\n");
        exit(1);
    }
    return (int)array_values($row)[0];
}

$stamp = (string)time() . random_int(100, 999);
$sceneTitle = 'AI Assist Service Scene ' . $stamp;
$characterName = 'AI Assist Service Character ' . $stamp;

execute_sql(
    "INSERT INTO scenes (slug, title, sort_order, summary, pressure, emotional_core, status) VALUES (?, ?, ?, ?, ?, ?, 'active')",
    ['ai-assist-service-scene-' . $stamp, $sceneTitle, Repository::nextSceneSortOrder(), 'Service summary ' . $stamp, 'Service pressure ' . $stamp, 'Service core ' . $stamp]
);
$sceneId = (int)db()->lastInsertId();
execute_sql(
    "INSERT INTO characters (slug, name, core_identity, current_want, current_fear, current_state, voice_notes, do_not_write, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'active')",
    ['ai-assist-service-character-' . $stamp, $characterName, 'Identity ' . $stamp, 'Original service want ' . $stamp, 'Fear ' . $stamp, 'State ' . $stamp, 'Voice ' . $stamp, 'Boundary ' . $stamp]
);
$characterId = (int)db()->lastInsertId();
execute_sql(
    "INSERT INTO scene_characters (scene_id, character_id, role_label, scene_want, tactic, leverage_notes, risk_notes, current_state) VALUES (?, ?, 'lead', 'Scene want', 'Tactic', 'Leverage', 'Risk', 'Scene state')",
    [$sceneId, $characterId]
);

$service = new AiAssistService();
$characterPromptId = ai_assist_id("SELECT id FROM ai_assist_prompts WHERE prompt_key = 'character_want_playable_objective'");
$characterPresetId = ai_assist_id("SELECT id FROM ai_assist_context_presets WHERE preset_key = 'character_aware'");
$mockProviderId = ai_assist_id("SELECT id FROM ai_assist_provider_profiles WHERE provider_key = 'ai_assist_mock_server'");
$browserProviderId = ai_assist_id("SELECT id FROM ai_assist_provider_profiles WHERE provider_key = 'lm_studio_browser_local'");

$basePayload = [
    'field_key' => 'character.want',
    'entity_id' => $characterId,
    'parent_context' => ['scene_id' => $sceneId],
    'current_value' => 'UNSAVED SERVICE WANT {{scene_pressure}}',
    'goal' => 'service goal once {{field_value}}',
    'prompt_id' => $characterPromptId,
    'context_preset_id' => $characterPresetId,
    'provider_profile_id' => $mockProviderId,
    'output_mode' => 'replacement_text',
];

$compiled = $service->compile($basePayload + ['context_variable_keys' => ['field_value', 'scene_pressure']]);
$contextKeys = array_map(static fn(array $value): string => (string)$value['key'], $compiled['context_values']);
if ($contextKeys !== ['field_value', 'scene_pressure']) {
    fwrite(STDERR, "Selected context keys were not respected: " . json_encode($contextKeys) . "\n");
    exit(1);
}
assert_contains($compiled['context_block'], 'UNSAVED SERVICE WANT {{scene_pressure}}', 'Compile uses unsaved field value literally');
assert_contains($compiled['context_block'], 'Service pressure', 'Compile includes selected scene pressure');
assert_not_contains($compiled['context_block'], $characterName, 'Compile omits unselected character name');
assert_contains($compiled['messages'][1]['content'], '{{scene_pressure}}', 'Compile does not recursively substitute field value placeholders');

$run = $service->generate($basePayload, 1);
if (($run['status'] ?? '') !== 'succeeded' || empty($run['results'][0]['result_text'])) {
    fwrite(STDERR, "Mock generation did not succeed\n");
    exit(1);
}
$storedWant = ai_assist_row_value('SELECT current_want FROM characters WHERE id = ?', [$characterId], 'current_want');
if (!str_contains($storedWant, 'Original service want')) {
    fwrite(STDERR, "Generation directly changed the target character want\n");
    exit(1);
}
$service->recordDecision(['run_id' => (int)$run['id'], 'action_taken' => 'replace', 'selected_result_index' => 0]);
$decision = row('SELECT accepted_action, selected_result_index FROM ai_assist_runs WHERE id = ?', [(int)$run['id']]);
if (($decision['accepted_action'] ?? '') !== 'replace' || (int)$decision['selected_result_index'] !== 0) {
    fwrite(STDERR, "Decision recording failed\n");
    exit(1);
}

try {
    $service->generate($basePayload + ['model' => 'bad model with spaces'], 1);
    fwrite(STDERR, "Invalid model was not rejected\n");
    exit(1);
} catch (RuntimeException $e) {
    assert_contains($e->getMessage(), 'Selected model is invalid', 'Invalid model rejection');
}

$browserPayload = array_merge($basePayload, ['provider_profile_id' => $browserProviderId, 'model' => 'service-browser-model']);
$pending = $service->startLocalRun($browserPayload, 1);
if (($pending['local_request']['body']['model'] ?? '') !== 'service-browser-model') {
    fwrite(STDERR, "Browser-local selected model was not used\n");
    exit(1);
}
$completed = $service->completeLocalRun([
    'run_id' => (int)$pending['run_id'],
    'nonce' => (string)$pending['nonce'],
    'provider_response' => [
        'id' => 'service-local-ok',
        'model' => 'service-browser-model',
        'choices' => [['message' => ['content' => 'Browser local service result']]],
    ],
]);
if (($completed['status'] ?? '') !== 'succeeded') {
    fwrite(STDERR, "Browser-local completion did not succeed\n");
    exit(1);
}
try {
    $service->completeLocalRun([
        'run_id' => (int)$pending['run_id'],
        'nonce' => (string)$pending['nonce'],
        'provider_response' => ['choices' => [['message' => ['content' => 'Replay']]],
    ]]);
    fwrite(STDERR, "Browser-local nonce replay was not rejected\n");
    exit(1);
} catch (RuntimeException $e) {
    assert_contains($e->getMessage(), 'Local run is not pending', 'Nonce replay rejection');
}

$emptyPending = $service->startLocalRun($browserPayload, 1);
$failed = $service->completeLocalRun([
    'run_id' => (int)$emptyPending['run_id'],
    'nonce' => (string)$emptyPending['nonce'],
    'provider_response' => ['id' => 'service-empty', 'model' => 'service-browser-model', 'choices' => [['message' => ['content' => '']]]],
]);
if (($failed['status'] ?? '') !== 'failed' || ($failed['error_code'] ?? '') !== 'OUTPUT_VALIDATION_FAILED') {
    fwrite(STDERR, "Empty browser-local output was not recorded as validation failure\n");
    exit(1);
}

$presetKey = 'service_required_exchange_' . $stamp;
execute_sql(
    'INSERT INTO ai_assist_context_presets (preset_key, name, description, field_key, status, created_by) VALUES (?, ?, ?, ?, "active", "test")',
    [$presetKey, 'Service Required Exchange ' . $stamp, 'Requires exchange context.', 'exchange.summary']
);
$requiredPresetId = (int)db()->lastInsertId();
execute_sql(
    'INSERT INTO ai_assist_context_preset_items (context_preset_id, variable_key, sort_order, required, options_json) VALUES (?, "exchange_recipe", 10, 1, "{}")',
    [$requiredPresetId]
);
$exchangePromptId = ai_assist_id("SELECT p.id FROM ai_assist_prompts p JOIN ai_assist_prompt_field_links pfl ON pfl.prompt_id = p.id WHERE pfl.field_key = 'exchange.summary' LIMIT 1");
$missing = $service->compile([
    'field_key' => 'exchange.summary',
    'current_value' => 'No exchange selected',
    'goal' => '',
    'prompt_id' => $exchangePromptId,
    'context_preset_id' => $requiredPresetId,
    'provider_profile_id' => $mockProviderId,
    'output_mode' => 'replacement_text',
]);
if (!empty($missing['can_generate']) || empty($missing['missing_required'])) {
    fwrite(STDERR, "Missing required context did not block generation\n");
    exit(1);
}

$repo = new PromptRepository();
$currentVersion = ai_assist_id('SELECT current_version_id FROM ai_assist_prompts WHERE id = ?', [$characterPromptId]);
try {
    $repo->createVersion($characterPromptId, $currentVersion + 999999, 's', 'u', 'c', [], 'stale expected version', 'test');
    fwrite(STDERR, "Stale prompt version conflict was not rejected\n");
    exit(1);
} catch (RuntimeException $e) {
    assert_contains($e->getMessage(), 'Prompt version changed', 'Stale version conflict rejection');
}

$provider = new OpenAiCompatibleProvider();
$providerResult = $provider->generate([
    'base_url' => 'http://example.com/v1',
    'execution_mode' => 'server',
    'settings_json' => '{"timeout_seconds":1}',
    'model' => 'test-model',
    'secret_ref' => null,
], ['messages' => []]);
if ($providerResult->success || $providerResult->errorCode !== 'PROVIDER_UNAVAILABLE' || !str_contains((string)$providerResult->errorMessage, 'HTTPS')) {
    fwrite(STDERR, "Unsafe remote provider URL was not rejected deterministically\n");
    exit(1);
}

pass('AI Assist service integration contract');
