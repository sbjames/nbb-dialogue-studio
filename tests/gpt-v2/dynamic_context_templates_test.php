<?php
declare(strict_types=1);

require_once __DIR__ . '/test_helpers.php';
require_once repo_root() . '/app/src/bootstrap.php';
require_once repo_root() . '/app/src/Repository.php';

use App\AiAssist\Database;
use App\AiAssist\DynamicContextService;
use App\AiAssist\DynamicContextTemplateRepository;
use App\AiAssist\DynamicContextTree;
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
try {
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
        ], 'dynamic-context-test', 'fixture', true, null);
        $exchange = row('SELECT id FROM scene_exchanges WHERE plan_id = ? AND exchange_order = 1', [$planId]);
        dynamic_assert((bool)$exchange, 'Fixture exchange exists');
        Repository::saveExchangeDialogue((int)$exchange['id'], 'Dynamic dialogue ' . $position, [
            ['order' => 1, 'speaker' => 'A', 'line' => 'Line one scene ' . $position],
            ['order' => 2, 'speaker' => 'B', 'line' => 'Line two scene ' . $position],
            ['order' => 3, 'speaker' => 'A', 'line' => 'Line three scene ' . $position],
        ], 'dynamic-context-test', null, true);
    }

    $config = [
        'schema_version' => 1,
        'root' => 'current_scene',
        'include_paths' => [
            'scene.title',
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
    dynamic_assert(str_contains(json_encode($explicitLinePacket['selected_fields'], JSON_THROW_ON_ERROR), 'Line three scene 1'), 'Explicit third line is selected');

    $missingPacket = $service->preview([
        'scene_id' => $sceneIds[0],
        'config' => ['include_paths' => ['scene.exchange_plan.exchanges.9.fields.title']],
    ]);
    dynamic_assert(str_contains(implode(' ', $missingPacket['warnings']), 'unavailable in this scene'), 'Missing positions produce visible warnings');

    execute_sql(
        'INSERT INTO dgen_exchange_drafts (draft_key, scene_id, title, recipe_snapshot_json, speaker_map_json, context_snapshot_json, user_instructions, object_context, workflow_status, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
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
    $templates->archive($templateId);
    dynamic_assert(!array_filter($templates->activeTemplates(), static fn(array $row): bool => (int)$row['id'] === $templateId), 'Archive removes template from active choices without deleting versions');
} finally {
    if ($templateId > 0) {
        execute_sql('DELETE FROM ai_assist_dynamic_context_templates WHERE id = ?', [$templateId]);
    }
    foreach ($sceneIds as $sceneId) {
        execute_sql('DELETE FROM scenes WHERE id = ?', [$sceneId]);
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
assert_contains($clusterService, 'selected_context_packet', 'Cluster AI payload includes the resolved selected context packet');

pass('Dynamic context templates and scene-relative packet resolution');
