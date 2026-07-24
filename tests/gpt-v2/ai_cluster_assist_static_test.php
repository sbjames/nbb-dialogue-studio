<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/src/bootstrap.php';

use App\AiClusterAssist\ClusterDefinitionRepository;
use App\AiClusterAssist\ClusterRequestValidator;
use App\AiClusterAssist\ClusterResponseValidator;

function assert_true(bool $condition, string $message): void
{
    if (!$condition) {
        fwrite(STDERR, "FAIL: {$message}\n");
        exit(1);
    }
}

$repo = new ClusterDefinitionRepository();
$scene = $repo->require('scene.setup');
$presentation = $repo->presentation($scene);
$exchange = $repo->require('exchange.setup');
$character = $repo->require('character.setup');

assert_true(isset($presentation['fields']['summary']), 'Scene setup cluster maps the real dialogue-writer summary field');
assert_true(isset($presentation['fields']['pressure']), 'Scene setup cluster includes pressure');
assert_true(isset($presentation['fields']['song_trigger']), 'Scene setup cluster includes song trigger');
assert_true(isset($exchange['fields']['intent']) && isset($exchange['fields']['outcome']), 'Exchange setup maps real dialogue-writer exchange fields');
assert_true(isset($exchange['fields']['object_context']), 'Exchange object context maps to the real object control');
assert_true(isset($character['fields']['scene_want']) && isset($character['fields']['tactic']), 'Character setup maps real scene-character controls');

$requestValidator = new ClusterRequestValidator();
$request = $requestValidator->validate([
    'schema_version' => 1,
    'mode' => 'quick_edit',
    'entity_id' => 12,
    'entity_type' => 'scene',
    'fields' => array_fill_keys(array_keys($scene['fields']), ''),
    'target_field_key' => 'pressure',
    'message' => 'Make the pressure public.',
    'history' => [['role' => 'user', 'content' => 'Keep the facts.']],
], $scene);
assert_true($request['target_field_key'] === 'pressure', 'Quick edit validates one registered target field');

$fieldChatRequest = $requestValidator->validate([
    'schema_version' => 1,
    'mode' => 'field_chat',
    'entity_id' => 12,
    'entity_type' => 'scene',
    'fields' => array_fill_keys(array_keys($scene['fields']), ''),
    'target_field_key' => 'pressure',
    'message' => 'Help me develop the pressure in more detail.',
], $scene);
assert_true($fieldChatRequest['target_field_key'] === 'pressure', 'Focused field chat validates one registered target field');

$validator = new ClusterResponseValidator();
$normalized = $validator->normalize(json_encode([
    'assistant_message' => 'Ready.',
    'proposals' => [
        ['field_key' => 'pressure', 'value' => 'A sharper pressure.', 'rationale' => 'More active.'],
        ['field_key' => 'deadline', 'value' => "Tonight\nbefore lights out.", 'rationale' => 'Clock.'],
        ['field_key' => 'exit_state', 'value' => 'Should be skipped.', 'rationale' => 'Locked.'],
    ],
], JSON_THROW_ON_ERROR), $scene, ['exit_state'], [
    'pressure' => 'Old pressure.',
    'deadline' => '',
    'exit_state' => '',
]);

assert_true(count($normalized['proposals']) === 2, 'Locked proposals are filtered');
assert_true($normalized['proposals'][1]['value'] === 'Tonight before lights out.', 'Short text proposals are normalized to one line');
assert_true($normalized['proposals'][0]['base_value'] === 'Old pressure.', 'Server attaches the trusted field snapshot as base value');

$threw = false;
try {
    $validator->normalize('{"proposals":[{"field_key":"unknown","value":"x"}]}', $scene);
} catch (RuntimeException $e) {
    $threw = true;
}
assert_true($threw, 'Unknown proposal fields are rejected');

$threw = false;
try {
    $validator->normalize('{"proposals":[{"field_key":"deadline","value":"Tonight."}]}', $scene, [], [], 'field_chat', 'pressure');
} catch (RuntimeException $e) {
    $threw = true;
}
assert_true($threw, 'Focused field chat rejects proposals for other fields');

$dialogueWriter = file_get_contents(__DIR__ . '/../../app/sister-site/assets/js/dialogue-writer.js') ?: '';
$sisterJs = file_get_contents(__DIR__ . '/../../app/sister-site/assets/js/sister-site.js') ?: '';
$endpoint = file_get_contents(__DIR__ . '/../../app/api/ai-assist/cluster.php') ?: '';

assert_true(str_contains($dialogueWriter, 'data-ai-cluster-field="'), 'Dialogue writer marks real controls as cluster fields');
assert_true(str_contains($dialogueWriter, 'data-ai-cluster-open'), 'Dialogue writer exposes the cluster trigger');
assert_true(str_contains($dialogueWriter, 'exchange.setup'), 'Dialogue writer exposes Exchange Assist');
assert_true(str_contains($dialogueWriter, 'character.setup'), 'Dialogue writer exposes Character Assist');
assert_true(str_contains($sisterJs, 'setupAiClusterAssist'), 'Sister-site JS boots AI Cluster Assist');
assert_true(str_contains($sisterJs, 'AI Chat'), 'Cluster workspace includes the chat interface');
assert_true(str_contains($sisterJs, 'data-ai-cluster-quick-generate'), 'Cluster workspace includes target-only quick edit');
assert_true(str_contains($sisterJs, 'Focus chat'), 'Cluster workspace exposes a field-focused chat control');
assert_true(str_contains($sisterJs, "'field_chat'"), 'Focused chat sends an isolated field-chat request mode');
assert_true(str_contains($sisterJs, 'field.control.value !== proposal.base_value'), 'Cluster workspace blocks stale proposals');
assert_true(str_contains($endpoint, 'ClusterAssistService'), 'Cluster endpoint routes to the service');
assert_true(!str_contains($endpoint, 'save_scene_meta'), 'Cluster endpoint does not write scene records');

echo "AI Cluster Assist static checks passed.\n";
