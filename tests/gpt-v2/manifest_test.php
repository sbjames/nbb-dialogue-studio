<?php
declare(strict_types=1);

require_once __DIR__ . '/test_helpers.php';

$schema = read_repo_file('custom-gpt-v2/openapi.actions.yaml');
$expected = [
    '/api/gpt-v2/health.php' => 'healthCheck',
    '/api/gpt-v2/manifest.php' => 'getRuntimeManifest',
    '/api/gpt-v2/plan.php' => 'planRequest',
    '/api/gpt-v2/context.php' => 'getContextPack',
    '/api/gpt-v2/execute.php' => 'executeOperation',
    '/api/gpt-v2/feedback.php' => 'recordFeedback',
];

foreach ($expected as $path => $operationId) {
    assert_contains($schema, $path . ':', "OpenAPI schema exposes {$path}");
    assert_contains($schema, 'operationId: ' . $operationId, "OpenAPI schema exposes {$operationId}");
    $file = repo_root() . '/app' . $path;
    if (!is_file($file)) {
        fwrite(STDERR, "Missing endpoint file for {$path}\n");
        exit(1);
    }
}

assert_contains($schema, 'name: X-GPT-V2-Key', 'OpenAPI schema uses the v2 API key header');
assert_contains($schema, 'https://nbb-gpt-proxy.stevieboyjames.workers.dev', 'OpenAPI schema uses the Cloudflare Worker');
assert_contains($schema, 'payload:', 'executeOperation exposes a payload object for operation-specific arguments');
assert_contains($schema, 'arguments:', 'executeOperation exposes arguments as a payload alias');
assert_contains($schema, 'scene_id:', 'executeOperation exposes scene_id as a compatibility fallback');
assert_contains($schema, 'scene_purpose:', 'executeOperation exposes scene_purpose as a compatibility fallback');
foreach ([
    'name:',
    'slug:',
    'title:',
    'act_number:',
    'scene_number:',
    'make_active:',
    'exchanges:',
    'exchanges_json:',
    'recipe:',
    'recipes:',
    'recipes_json:',
    'exchange_order:',
    'lines:',
    'lines_json:',
    'dialogue_text:',
    'make_current:',
] as $fallbackField) {
    assert_contains($schema, $fallbackField, "executeOperation exposes {$fallbackField} as a compatibility fallback");
}
assert_contains($schema, 'Preferred carrier for operation-specific arguments', 'executeOperation tells GPT where operation fields go');
assert_not_contains($schema, '/api/get-current-writing-packet.php', 'OpenAPI schema does not expose old GPT endpoints');
assert_not_contains($schema, 'X-NBB-Action-Token', 'OpenAPI schema does not reuse the old action token header');
assert_not_contains($schema, 'https://nnb.choirbuddy.com', 'OpenAPI schema does not point GPT Builder directly at Hostinger');

$manifestService = read_repo_file('app/src/AiRuntime/ManifestService.php');
assert_contains($manifestService, 'global_instruction_keys', 'Manifest includes global instruction keys');
assert_contains($manifestService, 'intent_hints', 'Manifest includes intent hints');
assert_contains($manifestService, 'modules', 'Manifest includes modules');

pass('gpt-v2 manifest contract');
