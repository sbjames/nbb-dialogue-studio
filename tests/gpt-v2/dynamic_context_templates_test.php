<?php
declare(strict_types=1);

require_once __DIR__ . '/test_helpers.php';
require_once repo_root() . '/app/src/bootstrap.php';
require_once repo_root() . '/app/src/Repository.php';

use App\AiAssist\Database;
use App\AiAssist\DynamicContextService;
use App\AiAssist\DynamicContextTemplateRepository;
use App\AiAssist\DynamicContextTree;
use App\AiAssist\PromptRepository;
use App\AiClusterAssist\ClusterAssistService;
use App\AiClusterAssist\ClusterDefinitionRepository;

Database::ensureSchema();
Repository::ensureExchangeTables();

function dynamic_assert(bool $condition, string $message): void
{
    if (!$condition) {
        fwrite(STDERR, "Assertion failed: {$message}\n");
        exit(1);
    }
}

$treeBuilder = new DynamicContextTree();
$normalized = $treeBuilder->normalizeConfig([
    'include_paths' => ['scene.title', 'scene.exchange_plan.exchanges.*.dialogue.lines.*'],
    'exclude_paths' => [],
    'dialogue' => ['line_limit_per_exchange' => 99],
]);
dynamic_assert($normalized['dialogue']['line_limit_per_exchange'] === 20, 'Dialogue line limit is capped at 20');

$invalidRejected = false;
try {
    $treeBuilder->normalizeConfig(['include_paths' => ['scene.password_hash']]);
} catch (RuntimeException) {
    $invalidRejected = true;
}
dynamic_assert($invalidRejected, 'Arbitrary non-registry fields are rejected');

$stamp = (string)time() . random_int(1000, 9999);
$sceneIds = [];
$templateId = 0;
$genericTemplateId = 0;
$ruleSetId = 0;
$canonItemId = 0;
$contextItemId = 0;
$attachedPromptId = 0;
try {
    execute_sql(
        'INSERT INTO rule_sets (slug, title, rules_text, status, is_active) VALUES (?, ?, ?, "active", 1)',
        ['dynamic-context-style-' . $stamp, 'Dynamic context style ' . $stamp, 'Write with clipped urgency. Keep every joke character-driven.']
    );
    $ruleSetId = (int)db()->lastInsertId();
    execute_sql(
        'INSERT INTO canon_items (entity_type, entity_name, item_key, item_value, status, source_label, priority) VALUES (?, ?, ?, ?, "active", ?, ?)',
        ['character', 'Rex', 'dynamic_secret_' . $stamp, 'Rex hides the dynamic-context letter.', 'dynamic-context-test', 2]
    );
    $canonItemId = (int)db()->lastInsertId();
    execute_sql(
        'INSERT INTO context_items (item_type, title, body, status, tags, source_label) VALUES (?, ?, ?, "active", ?, ?)',
        ['callback', 'Dynamic callback ' . $stamp, 'The letter must return before the song.', 'letter,callback', 'dynamic-context-test']
    );
    $contextItemId = (int)db()->lastInsertId();

    foreach ([1, 3] as $position) {
        execute_sql(
            "INSERT INTO scenes (slug, title, sort_order, summary, pressure, emotional_core, status) VALUES (?, ?, ?, ?, ?, ?, 'active')",
            [
                'dynamic-context-scene-' . $position . '-' . $stamp,
                'Dynamic Context Scene ' . $position . ' ' . $stamp,
                Repository::nextSceneSortOrder(),
                'Scene ' . $position . ' summary ' . $stamp,
                'Scene ' . $position . ' pressure ' . $stamp,
                'Scene ' . $position . ' core ' . $stamp,
            ]
        );
        $sceneId = (int)db()->lastInsertId();
        $sceneIds[] = $sceneId;
        $planId = Repository::saveSceneExchangePlan($sceneId, null, 'Plan ' . $position . ' ' . $stamp, [
            ['order' => 1, 'label' => 'Exchange one scene ' . $position, 'summary' => 'Summary one scene ' . $position],
            ['order' => 2, 'label' => 'Exchange two scene ' . $position, 'summary' => 'Summary two scene ' . $position],
            ['order' => 3, 'label' => 'Exchange three scene ' . $position, 'summary' => 'Summary three scene ' . $position],
            ['order' => 4, 'label' => 'Exchange four scene ' . $position, 'summary' => 'Summary four scene ' . $position],
        ], 'dynamic-context-test', 'fixture', true, null);
        $exchanges = rows('SELECT id, exchange_order FROM scene_exchanges WHERE plan_id = ? ORDER BY exchange_order', [$planId]);
        dynamic_assert(count($exchanges) === 4, 'Four fixture exchanges exist');
        foreach ($exchanges as $exchange) {
            $exchangeOrder = (int)$exchange['exchange_order'];
            Repository::saveExchangeBeats((int)$exchange['id'], [
                ['speaker_slot' => 'A', 'recipe_beat' => 'Structural beat one exchange ' . $exchangeOrder, 'adapted_beat' => 'Adapted beat one exchange ' . $exchangeOrder . ' scene ' . $position],
                ['speaker_slot' => 'B', 'recipe_beat' => 'Structural beat two exchange ' . $exchangeOrder, 'adapted_beat' => 'Adapted beat two exchange ' . $exchangeOrder . ' scene ' . $position],
            ], 'dynamic-context-test', true);
            Repository::saveExchangeDialogue((int)$exchange['id'], 'Dynamic dialogue ' . $position . ' exchange ' . $exchangeOrder, [
                ['order' => 1, 'speaker' => 'A', 'line' => 'Line one exchange ' . $exchangeOrder . ' scene ' . $position],
                ['order' => 2, 'speaker' => 'B', 'line' => 'Line two exchange ' . $exchangeOrder . ' scene ' . $position],
                ['order' => 3, 'speaker' => 'A', 'line' => 'Line three exchange ' . $exchangeOrder . ' scene ' . $position],
            ], 'dynamic-context-test', null, true);
        }
    }

    $config = [
        'schema_version' => 1,
        'root' => 'current_scene',
        'include_paths' => [
            'scene.title',
            'scene.writing_style.active_rule_set.rules_text',
            'scene.bible.canon.' . $canonItemId . '.item_value',
            'scene.bible.context_items.' . $contextItemId . '.body',
            'scene.exchange_plan.label',
            'scene.exchange_plan.exchanges.*.fields.summary',
            'scene.exchange_plan.exchanges.2.fields.title',
        ],
        'exclude_paths' => ['scene.exchange_plan.exchanges.1.fields.summary'],
        'dialogue' => ['line_limit_per_exchange' => 2],
    ];
    $service = new DynamicContextService();
    $sceneOne = $service->preview(['scene_id' => $sceneIds[0], 'config' => $config]);
    $sceneThree = $service->preview(['scene_id' => $sceneIds[1], 'config' => $config]);
    $pathsOne = array_column($sceneOne['selected_fields'], 'path');
    $pathsThree = array_column($sceneThree['selected_fields'], 'path');
    sort($pathsOne);
    sort($pathsThree);
    dynamic_assert($pathsOne === $pathsThree, 'Scene-relative structural selections rebind identically');
    dynamic_assert(in_array('scene.exchange_plan.exchanges.2.fields.summary', $pathsOne, true), 'Wildcard selects exchange two summary');
    dynamic_assert(!in_array('scene.exchange_plan.exchanges.1.fields.summary', $pathsOne, true), 'More-specific child exclusion wins');
    dynamic_assert(str_contains(json_encode($sceneThree['selected_fields'], JSON_THROW_ON_ERROR), 'Scene 3'), 'Resolved packet uses target scene values');
    dynamic_assert(in_array('scene.writing_style.active_rule_set.rules_text', $pathsThree, true), 'Active writing style can be selected');
    dynamic_assert(in_array('scene.bible.canon.' . $canonItemId . '.item_value', $pathsThree, true), 'Individual canon values can be selected');
    dynamic_assert(in_array('scene.bible.context_items.' . $contextItemId . '.body', $pathsThree, true), 'Individual living-bible notes can be selected');

    $explicitLinePacket = $service->preview([
        'scene_id' => $sceneIds[0],
        'config' => [
            'include_paths' => [
                'scene.exchange_plan.exchanges.1.dialogue.lines.*',
                'scene.exchange_plan.exchanges.1.dialogue.lines.3',
            ],
            'dialogue' => ['line_limit_per_exchange' => 1],
        ],
    ]);
    dynamic_assert($explicitLinePacket['stats']['dialogue_line_count'] === 1, 'Explicit line cherry-pick replaces automatic dialogue limit');
    dynamic_assert(str_contains(json_encode($explicitLinePacket['selected_fields'], JSON_THROW_ON_ERROR), 'Line three exchange 1 scene 1'), 'Explicit third line is selected');

    $genericConfig = [
        'schema_version' => 2,
        'root' => 'focused_exchange',
        'include_paths' => [
            'scene.pressure',
            'exchange_window.before.fields.title',
            'exchange_window.before.beats.*.adapted',
            'exchange_window.before.dialogue.lines.*.speaker',
            'exchange_window.before.dialogue.lines.*.text',
            'exchange_window.current.fields.title',
            'exchange_window.current.beats.*.adapted',
            'exchange_window.after.fields.title',
            'exchange_window.after.dialogue.lines.*.speaker',
            'exchange_window.after.dialogue.lines.*.text',
        ],
        'exclude_paths' => [],
        'exchange_window' => [
            'before' => ['range' => 'nearest', 'count' => 2, 'dialogue' => ['line_limit_per_exchange' => 2, 'take' => 'last']],
            'current' => ['dialogue' => ['line_limit_per_exchange' => 5, 'take' => 'first']],
            'after' => ['range' => 'all', 'count' => 1, 'dialogue' => ['line_limit_per_exchange' => 1, 'take' => 'first']],
        ],
    ];
    $genericTree = $service->tree(['scene_id' => $sceneIds[0], 'focused_exchange_order' => 3, 'config' => $genericConfig]);
    dynamic_assert((int)$genericTree['binding']['focused_exchange_order'] === 3, 'Generic tree previews the chosen focused exchange');
    dynamic_assert(count($genericTree['binding']['exchange_options']) === 4, 'Generic preview exposes every exchange as a focus option');
    dynamic_assert(str_contains(json_encode($genericTree['tree'], JSON_THROW_ON_ERROR), 'exchange_window.before.beats.*.adapted'), 'Generic tree exposes reusable before-exchange beat fields');

    $genericPacket = $service->preview(['scene_id' => $sceneIds[0], 'focused_exchange_order' => 3, 'config' => $genericConfig]);
    dynamic_assert($genericPacket['packet_type'] === 'focused_exchange_context_window', 'Version 2 produces a focused exchange window packet');
    dynamic_assert((int)$genericPacket['binding']['focused_exchange_order'] === 3, 'Packet focus is exchange three');
    dynamic_assert($genericPacket['stats']['before_exchange_count'] === 2, 'Nearest two previous exchanges are included');
    dynamic_assert($genericPacket['stats']['current_exchange_count'] === 1, 'Focused exchange is included');
    dynamic_assert($genericPacket['stats']['after_exchange_count'] === 1, 'All following exchanges are included');
    dynamic_assert($genericPacket['stats']['dialogue_line_count'] === 5, 'Before uses last two lines each and after uses first line');
    $genericJson = json_encode($genericPacket['content_tree'], JSON_THROW_ON_ERROR);
    dynamic_assert(str_contains($genericJson, 'Line three exchange 2 scene 1'), 'Previous exchange dialogue resolves from the preview scene');
    dynamic_assert(str_contains($genericJson, 'Line one exchange 4 scene 1'), 'Following exchange dialogue resolves from the preview scene');
    dynamic_assert(!str_contains($genericJson, 'Line one exchange 2 scene 1'), 'Before dialogue uses the configured last-line window');

    $genericOtherScene = $service->preview(['scene_id' => $sceneIds[1], 'focused_exchange_order' => 3, 'config' => $genericConfig]);
    dynamic_assert(str_contains(json_encode($genericOtherScene['selected_fields'], JSON_THROW_ON_ERROR), 'scene 3'), 'Generic selector resolves against another scene without saved scene IDs');

    $missingPacket = $service->preview([
        'scene_id' => $sceneIds[0],
        'config' => ['include_paths' => ['scene.exchange_plan.exchanges.9.fields.title']],
    ]);
    dynamic_assert(str_contains(implode(' ', $missingPacket['warnings']), 'unavailable in this scene'), 'Missing positions produce visible warnings');

    $focusedExchange = row(
        'SELECT se.id FROM scene_exchanges se JOIN scene_exchange_plans sep ON sep.id = se.plan_id WHERE sep.scene_id = ? AND sep.is_current = 1 AND se.exchange_order = 3 LIMIT 1',
        [$sceneIds[0]]
    );
    dynamic_assert((bool)$focusedExchange, 'Focused exchange fixture exists');
    execute_sql(
        'INSERT INTO dgen_exchange_drafts (draft_key, scene_id, title, recipe_snapshot_json, speaker_map_json, context_snapshot_json, user_instructions, object_context, workflow_status, promoted_exchange_id, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [
            'dynamic-context-draft-' . $stamp,
            $sceneIds[0],
            'Dynamic cluster draft ' . $stamp,
            '{"title":"Test recipe"}',
            '{"A":{"name":"Speaker A"}}',
            '[]',
            'Saved instructions',
            'Saved object',
            'draft',
            (int)$focusedExchange['id'],
            'test',
        ]
    );
    $draftId = (int)db()->lastInsertId();
    $exchangeDefinition = (new ClusterDefinitionRepository())->require('exchange.setup');
    $unsavedFields = array_fill_keys(array_keys($exchangeDefinition['fields']), 'UNSAVED CURRENT VALUE');
    $clusterService = new ClusterAssistService();
    $compile = new ReflectionMethod($clusterService, 'compile');
    $compiled = $compile->invoke($clusterService, [
        'schema_version' => 1,
        'mode' => 'generate_cluster',
        'cluster_key' => 'exchange.setup',
        'entity_type' => 'exchange_draft',
        'entity_id' => $draftId,
        'parent_scene_id' => $sceneIds[0],
        'fields' => $unsavedFields,
        'locked_fields' => [],
        'message' => 'Use selected scene context.',
        'context_selection' => [
            'include_paths' => ['scene.pressure'],
            'dialogue' => ['line_limit_per_exchange' => 5],
        ],
    ]);
    $clusterInput = json_decode((string)$compiled['field_value'], true, 512, JSON_THROW_ON_ERROR);
    dynamic_assert(isset($clusterInput['canonical_context']['selected_context_packet']), 'Deterministic Exchange Assist request contains selected_context_packet');
    dynamic_assert(
        ($clusterInput['canonical_context']['selected_context_packet']['focused_exchange_override']['fields']['pressure'] ?? '') === 'UNSAVED CURRENT VALUE',
        'Current unsaved focused exchange fields have explicit precedence in the packet'
    );

    $compiledGeneric = $compile->invoke($clusterService, [
        'schema_version' => 1,
        'mode' => 'generate_cluster',
        'cluster_key' => 'exchange.setup',
        'entity_type' => 'exchange_draft',
        'entity_id' => $draftId,
        'parent_scene_id' => $sceneIds[0],
        'fields' => $unsavedFields,
        'locked_fields' => [],
        'message' => 'Use the reusable exchange window.',
        'context_selection' => $genericConfig,
    ]);
    $genericClusterInput = json_decode((string)$compiledGeneric['field_value'], true, 512, JSON_THROW_ON_ERROR);
    $clusterPacket = $genericClusterInput['canonical_context']['selected_context_packet'] ?? [];
    dynamic_assert((int)($clusterPacket['binding']['focused_exchange_order'] ?? 0) === 3, 'Exchange Assist resolves a generic preset around its focused draft');
    dynamic_assert(($clusterPacket['stats']['before_exchange_count'] ?? 0) === 2, 'Exchange Assist includes configured previous exchanges automatically');
    dynamic_assert(($clusterPacket['stats']['after_exchange_count'] ?? 0) === 1, 'Exchange Assist includes configured following exchanges automatically');

    $templates = new DynamicContextTemplateRepository();
    $saved = $templates->save(null, 'Dynamic context test ' . $stamp, 'Scene-relative fixture', $treeBuilder->normalizeConfig($config), 'Version one', 'test');
    $templateId = (int)$saved['id'];
    $versionTwoConfig = $config;
    $versionTwoConfig['include_paths'][] = 'scene.pressure';
    $savedV2 = $templates->save($templateId, (string)$saved['name'], (string)$saved['description'], $treeBuilder->normalizeConfig($versionTwoConfig), 'Version two', 'test');
    dynamic_assert((int)$savedV2['current_version_number'] === 2, 'Saving an existing template creates an additive version');
    $resolvedSaved = $service->preview(['scene_id' => $sceneIds[1], 'template_id' => $templateId]);
    dynamic_assert((int)$resolvedSaved['template']['version'] === 2, 'Current saved version resolves for another scene');
    dynamic_assert(in_array('scene.pressure', array_column($resolvedSaved['selected_fields'], 'path'), true), 'Version two selection is used');
    $savedGeneric = $templates->save(null, 'Generic focused exchange ' . $stamp, 'Before/current/after fixture', $treeBuilder->normalizeConfig($genericConfig), 'Generic version one', 'test');
    $genericTemplateId = (int)$savedGeneric['id'];
    $resolvedGeneric = $service->preview(['scene_id' => $sceneIds[1], 'focused_exchange_order' => 3, 'template_id' => $genericTemplateId]);
    dynamic_assert($resolvedGeneric['packet_type'] === 'focused_exchange_context_window', 'Saved generic template resolves around the new focused exchange');

    $promptRepository = new PromptRepository();
    $basePrompt = $promptRepository->promptsForField('cluster.exchange_setup')[0] ?? null;
    dynamic_assert(is_array($basePrompt), 'Exchange Assist has a base prompt');
    $baseVersion = $promptRepository->requireVersion((int)$basePrompt['id'], null);
    $attachedPrompt = $promptRepository->createPromptForField(
        'cluster.exchange_setup',
        'Attached context test ' . $stamp,
        'Prompt-owned context fixture',
        (string)$basePrompt['output_mode'],
        (string)$baseVersion['system_template'],
        (string)$baseVersion['user_template'],
        (string)$baseVersion['output_contract'],
        'Attach context tree',
        'test',
        ['cluster_context' => ['context_template_id' => $genericTemplateId, 'context_template_version' => (int)$savedGeneric['current_version_number']]]
    );
    $attachedPromptId = (int)$attachedPrompt['id'];
    $compiledAttached = $compile->invoke($clusterService, [
        'schema_version' => 1,
        'mode' => 'generate_cluster',
        'cluster_key' => 'exchange.setup',
        'entity_type' => 'exchange_draft',
        'entity_id' => $draftId,
        'parent_scene_id' => $sceneIds[0],
        'fields' => $unsavedFields,
        'locked_fields' => [],
        'message' => 'Use the context attached to this prompt.',
        'prompt_id' => $attachedPromptId,
    ]);
    $attachedInput = json_decode((string)$compiledAttached['field_value'], true, 512, JSON_THROW_ON_ERROR);
    dynamic_assert(
        (int)($attachedInput['canonical_context']['selected_context_packet']['template']['id'] ?? 0) === $genericTemplateId,
        'Cluster prompt versions automatically resolve their attached context tree'
    );
    $templates->archive($templateId);
    dynamic_assert(!array_filter($templates->activeTemplates(), static fn(array $row): bool => (int)$row['id'] === $templateId), 'Archive removes template from active choices without deleting versions');
} finally {
    if ($attachedPromptId > 0) {
        execute_sql('DELETE FROM ai_assist_prompts WHERE id = ?', [$attachedPromptId]);
    }
    if ($genericTemplateId > 0) {
        execute_sql('DELETE FROM ai_assist_dynamic_context_templates WHERE id = ?', [$genericTemplateId]);
    }
    if ($templateId > 0) {
        execute_sql('DELETE FROM ai_assist_dynamic_context_templates WHERE id = ?', [$templateId]);
    }
    foreach ($sceneIds as $sceneId) {
        execute_sql('DELETE FROM scenes WHERE id = ?', [$sceneId]);
    }
    if ($contextItemId > 0) {
        execute_sql('DELETE FROM context_items WHERE id = ?', [$contextItemId]);
    }
    if ($canonItemId > 0) {
        execute_sql('DELETE FROM canon_items WHERE id = ?', [$canonItemId]);
    }
    if ($ruleSetId > 0) {
        execute_sql('DELETE FROM rule_sets WHERE id = ?', [$ruleSetId]);
    }
}

$schema = read_repo_file('app/sql/schema.sql');
$page = read_repo_file('app/sister-site/context-presets.php');
$javascript = read_repo_file('app/sister-site/assets/js/context-presets.js');
$clusterService = read_repo_file('app/src/AiClusterAssist/ClusterAssistService.php');
assert_contains($schema, 'ai_assist_dynamic_context_template_versions', 'Schema contains versioned dynamic context storage');
assert_contains($page, 'data-context-presets-page', 'Dedicated context presets page has the shared mount point');
assert_contains($javascript, 'indeterminate', 'Tree implements tri-state checkbox state');
assert_contains($javascript, 'Expand selected', 'Tree exposes selected-branch expansion');
assert_contains($javascript, 'data-context-reset', 'Tree can expose an optional reset-to-default control');
assert_contains($javascript, 'resetToDefault', 'Prompt context reset restores its supplied starter configuration');
assert_contains($clusterService, 'selected_context_packet', 'Cluster AI payload includes the resolved selected context packet');
assert_contains($clusterService, "model_params_json", 'Cluster AI can resolve context attached to a prompt version');

pass('Dynamic context templates and scene-relative packet resolution');
