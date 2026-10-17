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
$exchangeRow = $repo->require('exchange.beat');
assert_true(isset($exchangeRow['fields']['structural_beat']) && isset($exchangeRow['fields']['dialogue']) && isset($exchangeRow['fields']['adapted_beat']), 'Exchange row assistant maps structural beat, dialogue, and adapted beat');
$exchangeRows = $repo->require('exchange.rows');
assert_true(isset($exchangeRows['fields']['rows_json']), 'Exchange rows assistant accepts the complete ordered row set');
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

$rowsNormalized = $validator->normalize(json_encode([
    'message' => 'Coordinated.',
    'changes' => [[
        'field_key' => 'rows_json',
        'value' => [[
            'beat_key' => 'beat-a',
            'structural_beat' => 'A presses B.',
            'dialogue' => 'Answer me.',
            'adapted_beat' => 'The pressure becomes public.',
        ]],
    ]],
], JSON_THROW_ON_ERROR), $exchangeRows, [], ['rows_json' => '[]']);
assert_true(json_decode($rowsNormalized['proposals'][0]['value'], true, 512, JSON_THROW_ON_ERROR)[0]['beat_key'] === 'beat-a', 'Rows assistant preserves structured JSON proposals');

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
$appJs = file_get_contents(__DIR__ . '/../../app/assets/js/app.js') ?: '';
$draftApi = file_get_contents(__DIR__ . '/../../app/sister-site/dialogue-generator-drafts-api.php') ?: '';
$sisterCss = file_get_contents(__DIR__ . '/../../app/sister-site/assets/css/sister-site.css') ?: '';
$endpoint = file_get_contents(__DIR__ . '/../../app/api/ai-assist/cluster.php') ?: '';
$layout = file_get_contents(__DIR__ . '/../../app/sister-site/includes/layout.php') ?: '';

assert_true(str_contains($dialogueWriter, 'data-ai-cluster-field="'), 'Dialogue writer marks real controls as cluster fields');
assert_true(str_contains($dialogueWriter, 'data-ai-exchange-assist-open'), 'Dialogue writer exposes the dedicated Exchange Assist trigger');
assert_true(str_contains($dialogueWriter, 'data-ai-exchange-row-assist-open'), 'Dialogue writer exposes the row-level assistant trigger');
assert_true(str_contains($dialogueWriter, 'data-ai-exchange-rows-assist-open'), 'Dialogue writer exposes the bulk exchange rows assistant trigger');
assert_true(str_contains($dialogueWriter, 'data-a-stop data-ai-exchange-row-assist-open'), 'Row Assist does not trigger a row redraw while opening');
assert_true(str_contains($dialogueWriter, 'exchange.setup'), 'Dialogue writer exposes Exchange Assist');
assert_true(str_contains($dialogueWriter, 'character.setup'), 'Dialogue writer exposes Character Assist');
assert_true(str_contains($sisterJs, 'setupAiClusterAssist'), 'Sister-site JS boots AI Cluster Assist');
assert_true(str_contains($sisterJs, 'setupExchangeAssist'), 'Sister-site JS boots the dedicated Exchange Assist modal');
assert_true(str_contains($sisterJs, 'setupExchangeRowAssist'), 'Sister-site JS boots the row-level assistant modal');
assert_true(str_contains($sisterJs, 'setupExchangeRowsAssist'), 'Sister-site JS boots the bulk exchange rows assistant modal');
assert_true(str_contains($sisterJs, 'AI Exchange Rows Assist'), 'Bulk assistant labels the exchange rows workspace clearly');
assert_true(str_contains($sisterJs, 'Apply all unlocked rows'), 'Bulk assistant applies coordinated rows while respecting locks');
assert_true(str_contains($sisterJs, 'data-ai-exchange-rows-view'), 'Bulk assistant exposes row field view controls');
assert_true(str_contains($sisterJs, 'data-ai-exchange-rows-chat-only'), 'Bulk assistant can be kept in chat-only planning mode');
assert_true(str_contains($sisterJs, 'select[data-a="beat-slot"]'), 'Bulk assistant exposes the source beat speaker choices');
assert_true(str_contains($sisterJs, 'Add as version'), 'Generated exchange row fields can be retained as versions before apply');
assert_true(str_contains($sisterJs, 'ai-cluster-version-nav'), 'Every visible exchange row field exposes version navigation');
assert_true(str_contains($sisterJs, 'ai-cluster-row-toolbar'), 'Each exchange row exposes its editing toolbar');
assert_true(str_contains($sisterJs, 'runtime.selectedBeatKey === row.beat_key'), 'Row toolbars expand only for the selected exchange row');
assert_true(str_contains($sisterJs, 'ai-cluster-row-lock'), 'Each exchange row exposes a persistent row lock checkbox');
assert_true(str_contains($sisterJs, 'ai-cluster-compact-check'), 'Structural, dialogue, and adapted fields expose compact lock checkboxes');
assert_true(str_contains($sisterJs, 'ai-cluster-row-focus'), 'Each exchange row can become the exclusive AI focus');
assert_true(str_contains($sisterJs, 'FOCUS CONSTRAINT:'), 'Exchange row requests tell the AI to preserve everything outside the selected focus');
assert_true(str_contains($sisterJs, "focusAllows(expected.beat_key, 'structural_beat')"), 'Focused proposals enforce unchanged values outside the selected field');
assert_true(!str_contains($sisterJs, 'meta.textContent = row.locked ?'), 'Exchange Rows Assist does not expose internal beat IDs');
assert_true(str_contains($draftApi, "'save_row_field_version'"), 'Draft API can save a generated row field as a version');
assert_true(str_contains($draftApi, "'select_row_field_version'"), 'Draft API can select a current row field version');
assert_true(str_contains($draftApi, "'apply_row_field_versions'"), 'Draft API can apply generated row field versions in bulk');
assert_true(str_contains($draftApi, "'set_row_lock'"), 'Draft API persists row locks');
assert_true(str_contains($draftApi, "'set_row_field_lock'"), 'Draft API persists per-field locks');
assert_true(str_contains($sisterCss, '.ai-cluster-version-nav button'), 'Version controls have scoped compact styling');
assert_true(str_contains($sisterCss, '.ai-assist-modal.is-cluster-prompt-library'), 'Cluster prompt library has scoped modal styling');
assert_true(str_contains($sisterCss, '--color-surface: #18191a'), 'Cluster prompt library and context tree use the dark surface palette');
assert_true(str_contains($sisterCss, 'color-scheme: dark'), 'Cluster prompt controls request native dark form rendering');
assert_true(str_contains($sisterJs, "modalClass: 'ai-cluster-assist ai-exchange-assist'"), 'Exchange Assist uses its own modal instance while reusing the cluster workspace');
assert_true(str_contains($sisterJs, 'Custom context'), 'Exchange Assist exposes custom context controls');
assert_true(str_contains($sisterJs, 'populateBlankFieldsOnOpen: false'), 'Exchange Assist waits for an explicit user generation action before filling blank fields');
assert_true(str_contains($sisterJs, 'chatOnlyAvailable: true'), 'Exchange Assist enables chat-only discussion mode by default');
assert_true(str_contains($sisterJs, 'options.chatOnlyAvailable !== false'), 'Shared Cluster Assist enables chat-only discussion mode by default');
assert_true(str_contains($sisterJs, 'data-ai-cluster-chat-only'), 'Exchange Assist exposes a Chat only checkbox in its provider controls');
assert_true(str_contains($sisterJs, 'if (!chatOnly) mergeProposals'), 'Chat-only responses cannot create exchange field proposals client-side');
assert_true(str_contains($sisterJs, 'data-ai-cluster-prompts'), 'Shared Cluster Assist exposes a prompt library button in the modal header');
assert_true(str_contains($sisterJs, 'data-ai-exchange-rows-prompts'), 'Exchange Rows Assist exposes a prompt library button in the modal header');
assert_true(str_contains($appJs, 'window.NbbAiPromptLibrary'), 'Shared AI Assist exposes its interactive versioned prompt editor to Cluster Assist');
assert_true(str_contains($appJs, 'is-cluster-prompt-library'), 'Cluster prompt editing opens as a dedicated full-screen page');
assert_true(str_contains($layout, 'data-ai-assist-open-prompt-context'), 'Prompt library exposes the tree-style prompt context editor');
assert_true(str_contains($layout, 'data-ai-assist-prompt-context-builder'), 'Prompt context editor reuses the dynamic context tree builder');
assert_true(str_contains($layout, 'data-ai-assist-reset-prompt-template'), 'Prompt template editor can reset to the field default prompt');
assert_true(str_contains($appJs, 'cluster_context'), 'Prompt versions retain their attached context selection');
assert_true(str_contains($appJs, "useLabel: 'Attach to prompt'"), 'Context tree can be explicitly attached to the prompt');
assert_true(str_contains($appJs, 'defaultPromptContextSelection'), 'Unattached prompts open with a useful starter context selection');
assert_true(str_contains($appJs, "'exchange_window.current.dialogue.lines.*.text'"), 'Starter prompt context includes a bounded current-exchange dialogue window');
assert_true(str_contains($appJs, 'resetPromptTemplate'), 'Prompt reset restores the active saved default without writing immediately');
assert_true(str_contains($sisterJs, 'AI Chat'), 'Cluster workspace includes the chat interface');
assert_true(str_contains($sisterJs, 'data-ai-cluster-quick-generate'), 'Cluster workspace includes target-only quick edit');
assert_true(str_contains($sisterJs, 'Focus chat'), 'Cluster workspace exposes a field-focused chat control');
assert_true(str_contains($sisterJs, "'field_chat'"), 'Focused chat sends an isolated field-chat request mode');
assert_true(str_contains($sisterJs, 'field.control.value !== proposal.base_value'), 'Cluster workspace blocks stale proposals');
assert_true(str_contains($endpoint, 'ClusterAssistService'), 'Cluster endpoint routes to the service');
assert_true(!str_contains($endpoint, 'save_scene_meta'), 'Cluster endpoint does not write scene records');

echo "AI Cluster Assist static checks passed.\n";
