<?php
declare(strict_types=1);

require_once __DIR__ . '/test_helpers.php';
require_once repo_root() . '/app/src/AiAssist/FieldRegistry.php';
require_once repo_root() . '/app/src/AiAssist/ContextRegistry.php';
require_once repo_root() . '/app/src/AiAssist/PromptCompiler.php';
require_once repo_root() . '/app/src/AiAssist/OutputValidator.php';
require_once repo_root() . '/app/src/AiAssist/RunRepository.php';
require_once repo_root() . '/app/src/AiAssist/Providers/ProviderResult.php';
require_once repo_root() . '/app/src/AiAssist/Providers/ProviderInterface.php';
require_once repo_root() . '/app/src/AiAssist/Providers/MockProvider.php';

use App\AiAssist\ContextRegistry;
use App\AiAssist\FieldRegistry;
use App\AiAssist\OutputValidator;
use App\AiAssist\PromptCompiler;
use App\AiAssist\RunRepository;
use App\AiAssist\Providers\MockProvider;

$schema = read_repo_file('app/sql/schema.sql');
$index = read_repo_file('app/index.php');
$js = read_repo_file('app/assets/js/app.js');
$sisterLayout = read_repo_file('app/sister-site/includes/layout.php');
$sisterJs = read_repo_file('app/sister-site/assets/js/sister-site.js');
$sisterCss = read_repo_file('app/sister-site/assets/css/sister-site.css');
$docs = read_repo_file('docs/AI_FIELD_ASSIST_FIELD_INVENTORY.md');
$service = read_repo_file('app/src/AiAssist/AiAssistService.php');
$database = read_repo_file('app/src/AiAssist/Database.php');
$promptRepo = read_repo_file('app/src/AiAssist/PromptRepository.php');
$admin = read_repo_file('app/admin/ai-assist.php');

foreach ([
    'ai_assist_field_settings',
    'ai_assist_prompts',
    'ai_assist_prompt_field_links',
    'ai_assist_prompt_versions',
    'ai_assist_context_presets',
    'ai_assist_context_preset_items',
    'ai_assist_instruction_blocks',
    'ai_assist_prompt_instruction_links',
    'ai_assist_provider_profiles',
    'ai_assist_runs',
    'ai_assist_run_results',
] as $table) {
    assert_contains($schema, 'CREATE TABLE IF NOT EXISTS ' . $table, "Schema includes {$table}");
    assert_contains($database, 'CREATE TABLE IF NOT EXISTS ' . $table, "Runtime ensure creates {$table}");
}

assert_contains($database, 'qwen3.5-9b-uncensored-hauhaucs-aggressive', 'LM Studio smoke model is seeded');
assert_contains($database, 'ai_assist_mock_server', 'Deterministic server stub provider is seeded');
assert_contains($database, 'lm_studio_browser_local', 'Browser-local provider is seeded');
assert_contains($database, 'Character Want - Playable Objective', 'Character want seed prompt exists');
assert_contains($database, 'Dialogue Alternatives', 'Dialogue alternatives seed prompt exists');
assert_contains($database, 'Exchange Plan Outliner', 'Exchange plan outline seed prompt exists');
assert_contains($database, 'Shorten Without Losing Intent', 'Shorten seed prompt exists');
assert_contains($database, 'Character Description - Playable Portrait', 'Character description prompt seed exists');
assert_contains($database, 'Scene Summary - Dramatic Spine', 'Scene summary prompt seed exists');
assert_contains($database, 'Exchange Recipe - Microbeats', 'Exchange recipe prompt seed exists');
assert_contains($database, 'Writing Rules - Actionable', 'Rule prompt seed exists');

assert_contains($index, 'data-ai-assist-trigger', 'Main UI renders AI Assist triggers');
assert_contains($index, 'data-ai-assist-modal', 'Main UI renders one shared modal');
assert_contains($index, 'data-ai-assist-model', 'Main UI renders AI Assist model selector');
assert_contains($index, 'data-ai-assist-context-variables', 'Main UI renders context variable selector');
assert_contains($index, 'data-ai-assist-placeholders', 'Main UI renders substitution-string guidance');
assert_contains($index, "ai_assist_button('character.want'", 'Character want is wired');
assert_contains($index, "ai_assist_button('dialogue.text'", 'Dialogue lines are wired');
assert_contains($index, 'admin/ai-assist.php', 'Navigation links AI Assist management');
assert_contains($sisterLayout, 'data-ai-assist-modal', 'Sister site renders shared AI Assist modal');
assert_contains($sisterLayout, 'data-ai-assist-placeholders', 'Sister site renders substitution-string guidance');
assert_contains($sisterLayout, "../api/ai-assist/bootstrap.php", 'Sister site points AI Assist at parent API endpoints');
assert_contains($sisterLayout, '../assets/js/app.js', 'Sister site loads shared AI Assist controller');
assert_contains($sisterJs, 'setupSisterAiAssistFields', 'Sister site auto-enhances text fields with AI Assist');
assert_contains($sisterJs, 'data-ai-batch-config-field', 'Sister section assist can configure each field separately');
assert_contains($sisterJs, 'data-ai-batch-prompt', 'Sister section assist exposes prompt selection');
assert_contains($sisterJs, 'data-ai-batch-version', 'Sister section assist exposes immutable prompt versions');
assert_contains($sisterJs, 'data-ai-batch-context-variables', 'Sister section assist exposes substitution/context variables');
assert_contains($sisterJs, 'data-ai-batch-placeholders', 'Sister section assist exposes prompt placeholder guidance');
assert_contains($sisterJs, 'data-ai-batch-save-version', 'Sister section assist can save a new prompt version');
assert_contains($sisterJs, 'previewBatchPrompt', 'Sister section assist can preview compiled requests');
assert_contains($sisterJs, 'payloadFor(field, bootstrap)', 'Sister section assist generates through configured per-field prompts');
assert_contains($sisterJs, 'applyBatchDecision', 'Sister section assist compares results before applying them');
assert_contains($sisterJs, 'data-ai-batch-history', 'Sister section assist shows per-field run history');
assert_contains($sisterJs, "fieldKey = 'dialogue.text'", 'Sister dialogue text maps to AI Assist dialogue field');
assert_contains($sisterJs, "fieldKey = hasExchangeContext ? 'exchange.summary' : 'scene.summary'", 'Sister summary fields map by context');
assert_contains($sisterJs, "fieldKey = hasExchangeContext ? 'exchange.recipe' : 'recipe.content'", 'Sister recipe fields map by context');
assert_contains($sisterCss, '.ai-assist-modal', 'Sister site styles AI Assist modal');
assert_contains($sisterCss, '.ai-assist-trigger', 'Sister site styles AI Assist trigger');
assert_contains($admin, 'create_prompt', 'Management UI can create prompts');
assert_contains($admin, 'update_prompt_links', 'Management UI can link prompts to fields');
assert_contains($admin, 'create_prompt_version', 'Management UI can create prompt versions');
assert_contains($admin, 'save_context_preset', 'Management UI can manage context presets');
assert_contains($admin, 'save_instruction', 'Management UI can manage instruction blocks');
assert_contains($admin, 'save_provider', 'Management UI can manage provider profiles');
assert_contains($admin, 'purge_runs', 'Management UI documents run-history retention action');

assert_contains($js, 'data-ai-assist-trigger', 'JS delegates AI Assist trigger clicks');
assert_contains($js, 'current_value: fieldValue()', 'JS sends unsaved current field value');
assert_contains($js, 'startLocalRun', 'JS supports browser-local start');
assert_contains($js, 'completeLocalRun', 'JS supports browser-local completion callback');
assert_contains($js, '/models', 'JS discovers local model lists');
assert_contains($js, 'model: els.model', 'JS sends selected model');
assert_contains($js, 'context_variable_keys', 'JS sends selected context variable keys');
assert_contains($js, 'recordDecision', 'JS records accept/reject decisions');
assert_contains($js, 'ai-assist-comparison', 'JS renders current-versus-result comparison');
assert_contains($js, 'renderTemplatePlaceholderList', 'JS renders substitution-string guidance');
assert_contains($js, 'Regenerate', 'JS renders per-result regenerate action');
assert_contains($js, 'The field changed since generation started', 'JS protects stale field applications');

assert_contains($promptRepo, 'Provider profile is missing or disabled', 'Repository validates provider profile server-side');
assert_contains($service, 'browser_local', 'Service supports browser-local mode');
assert_contains($service, 'pending_local', 'Service stores pending browser-local runs');
assert_contains($service, 'selectedModel', 'Service validates per-run model overrides');
assert_contains($service, 'contextItemsForRun', 'Service filters selected context variables server-side');
assert_contains($service, 'secret_ref', 'Service keeps provider secret references server-side');

assert_contains($docs, '| Active scene editor pressure | `scene.pressure`', 'Inventory includes scene pressure');
assert_contains($docs, '| Existing character edit fields | matching `character.*` keys', 'Inventory includes existing character edit fields');
assert_contains($docs, '| Scene dialogue line editor | `dialogue.text`', 'Inventory includes dialogue editor lines');

$definitions = FieldRegistry::definitions();
$dialogueContract = (string)($definitions['exchange_draft.dialogue']['locked_output_contract'] ?? '');
$lineContract = (string)($definitions['exchange_draft.line']['locked_output_contract'] ?? '');
if (str_contains($dialogueContract, '"action"') || str_contains($lineContract, '"action"') || !str_contains($dialogueContract, 'Stage directions must be their own beat')) {
    fwrite(STDERR, "Exchange draft dialogue contract allows attached stage directions\n");
    exit(1);
}
$seen = [];
foreach ($definitions as $key => $definition) {
    if (isset($seen[$key])) {
        fwrite(STDERR, "Duplicate field key {$key}\n");
        exit(1);
    }
    $seen[$key] = true;
    foreach ($definition['allowed_context_keys'] as $contextKey) {
        if (!in_array($contextKey, ContextRegistry::keys(), true)) {
            fwrite(STDERR, "Unknown context key {$contextKey} on {$key}\n");
            exit(1);
        }
    }
    if (!isset($definitions[$key]['default_context_preset'])) {
        fwrite(STDERR, "Missing default preset on {$key}\n");
        exit(1);
    }
}

$compiler = new PromptCompiler();
$field = FieldRegistry::get('character.want');
$version = [
    'system_template' => 'System {{field_label}} {{additional_instructions}} {{output_contract}}',
    'user_template' => 'Value {{field_value}} Goal {{goal}} Context {{context_block}} Direct {{scene_pressure}}',
    'output_contract' => 'Return text only.',
];
$context = [
    ['key' => 'field_value', 'label' => 'Field value', 'status' => 'available', 'text' => 'He wants {{scene_pressure}} literally.', 'required' => true],
    ['key' => 'scene_pressure', 'label' => 'Scene pressure', 'status' => 'available', 'text' => 'Public pressure {{goal}}', 'required' => false],
];
$compiled = $compiler->compile($field, $version, $context, [['body' => 'Preserve canon.']], 'He wants {{scene_pressure}} literally.', 'Escalate');
assert_contains($compiled['messages'][1]['content'], 'He wants {{scene_pressure}} literally.', 'Compiler does not recursively substitute field value placeholders');
assert_contains($compiled['messages'][1]['content'], 'Public pressure {{goal}}', 'Compiler does not recursively substitute context placeholders');
assert_contains($compiled['messages'][1]['content'], 'Escalate', 'Compiler substitutes goal once');

try {
    $compiler->compile($field, ['system_template' => '{{unknown_key}}', 'user_template' => '', 'output_contract' => ''], [], [], '', '');
    fwrite(STDERR, "Unknown placeholder was not rejected\n");
    exit(1);
} catch (RuntimeException $e) {
    assert_contains($e->getMessage(), 'Unknown prompt placeholder', 'Unknown placeholder rejection message');
}

$validator = new OutputValidator();
$alternatives = $validator->normalizeCandidates("1. First\n2. Second\n3. Third", 'alternatives', FieldRegistry::get('dialogue.text'));
if (count($alternatives) !== 3 || $alternatives[0] !== 'First') {
    fwrite(STDERR, "Alternative normalization failed\n");
    exit(1);
}
try {
    $validator->normalizeCandidates("1. One\n2. Two", 'alternatives', FieldRegistry::get('dialogue.text'));
    fwrite(STDERR, "Bad alternative count was not rejected\n");
    exit(1);
} catch (RuntimeException $e) {
    assert_contains($e->getMessage(), 'Expected exactly 3 alternatives', 'Alternative count rejection');
}

$mock = new MockProvider();
$result = $mock->generate(['model' => 'mock'], ['field_key' => 'character.want', 'current_value' => 'unsaved want', 'goal' => 'goal text', 'output_mode' => 'replacement_text', 'messages' => [['role' => 'user', 'content' => 'unsaved want goal text']]]);
if (!$result->success || !str_contains($result->candidates[0], 'unsaved want') || empty($result->metadata['captured_contains_goal'])) {
    fwrite(STDERR, "Mock provider did not echo deterministic request details\n");
    exit(1);
}

$scrubbed = (new RunRepository())->scrub(['Authorization' => 'Bearer secret-token', 'api_key' => 'raw-secret', 'safe' => 'ok']);
if (($scrubbed['Authorization'] ?? '') !== '[redacted]' || ($scrubbed['api_key'] ?? '') !== '[redacted]') {
    fwrite(STDERR, "Secret scrubbing failed\n");
    exit(1);
}

pass('AI Assist static/unit contract');
