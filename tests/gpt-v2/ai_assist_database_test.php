<?php
declare(strict_types=1);

require_once __DIR__ . '/test_helpers.php';
require_once repo_root() . '/app/src/bootstrap.php';
require_once repo_root() . '/app/src/Repository.php';

use App\AiAssist\Database;
use App\AiAssist\FieldRegistry;

Database::ensureSchema();

function ai_assist_scalar(string $sql, array $params = []): int
{
    $row = row($sql, $params);
    if (!$row) {
        fwrite(STDERR, "Missing scalar for query: {$sql}\n");
        exit(1);
    }
    return (int)array_values($row)[0];
}

function ai_assist_assert_same(int $expected, int $actual, string $message): void
{
    if ($expected !== $actual) {
        fwrite(STDERR, "Assertion failed: {$message}; expected {$expected}, got {$actual}\n");
        exit(1);
    }
}

$schemaSql = read_repo_file('app/sql/schema.sql');
foreach ([
    'ai_assist_prompts',
    'ai_assist_prompt_versions',
    'ai_assist_prompt_field_links',
    'ai_assist_context_presets',
    'ai_assist_context_preset_items',
    'ai_assist_instruction_blocks',
    'ai_assist_provider_profiles',
    'ai_assist_field_settings',
    'ai_assist_runs',
    'ai_assist_run_results',
] as $table) {
    assert_contains($schemaSql, 'CREATE TABLE IF NOT EXISTS ' . $table, 'schema.sql contains ' . $table);
    ai_assist_scalar('SELECT COUNT(*) FROM ' . $table);
}

$seed = new ReflectionMethod(Database::class, 'seed');

$seed->invoke(null);
$countsAfterFirstSeed = [
    'prompts' => ai_assist_scalar('SELECT COUNT(*) FROM ai_assist_prompts'),
    'versions' => ai_assist_scalar('SELECT COUNT(*) FROM ai_assist_prompt_versions'),
    'links' => ai_assist_scalar('SELECT COUNT(*) FROM ai_assist_prompt_field_links'),
    'presets' => ai_assist_scalar('SELECT COUNT(*) FROM ai_assist_context_presets'),
    'preset_items' => ai_assist_scalar('SELECT COUNT(*) FROM ai_assist_context_preset_items'),
    'instructions' => ai_assist_scalar('SELECT COUNT(*) FROM ai_assist_instruction_blocks'),
    'providers' => ai_assist_scalar('SELECT COUNT(*) FROM ai_assist_provider_profiles'),
    'settings' => ai_assist_scalar('SELECT COUNT(*) FROM ai_assist_field_settings'),
];
$seed->invoke(null);
$countsAfterSecondSeed = [
    'prompts' => ai_assist_scalar('SELECT COUNT(*) FROM ai_assist_prompts'),
    'versions' => ai_assist_scalar('SELECT COUNT(*) FROM ai_assist_prompt_versions'),
    'links' => ai_assist_scalar('SELECT COUNT(*) FROM ai_assist_prompt_field_links'),
    'presets' => ai_assist_scalar('SELECT COUNT(*) FROM ai_assist_context_presets'),
    'preset_items' => ai_assist_scalar('SELECT COUNT(*) FROM ai_assist_context_preset_items'),
    'instructions' => ai_assist_scalar('SELECT COUNT(*) FROM ai_assist_instruction_blocks'),
    'providers' => ai_assist_scalar('SELECT COUNT(*) FROM ai_assist_provider_profiles'),
    'settings' => ai_assist_scalar('SELECT COUNT(*) FROM ai_assist_field_settings'),
];
foreach ($countsAfterFirstSeed as $key => $count) {
    ai_assist_assert_same($count, $countsAfterSecondSeed[$key], 'seed is idempotent for ' . $key);
}

$originalProvider = row("SELECT base_url, model, settings_json, enabled, is_default FROM ai_assist_provider_profiles WHERE provider_key = 'lm_studio_browser_local'");
if (!$originalProvider) {
    fwrite(STDERR, "Missing LM Studio browser-local provider profile\n");
    exit(1);
}

$customModel = 'database-test-model-' . time();
$customUrl = 'http://127.0.0.1:1234/v1';
$customSettings = '{"temperature":0.11,"max_tokens":321}';
execute_sql(
    "UPDATE ai_assist_provider_profiles SET base_url = ?, model = ?, settings_json = ?, enabled = 1 WHERE provider_key = 'lm_studio_browser_local'",
    [$customUrl, $customModel, $customSettings]
);
$seed->invoke(null);
$provider = row("SELECT base_url, model, settings_json, enabled FROM ai_assist_provider_profiles WHERE provider_key = 'lm_studio_browser_local'");
if (!$provider || $provider['base_url'] !== $customUrl || $provider['model'] !== $customModel || $provider['settings_json'] !== $customSettings || (int)$provider['enabled'] !== 1) {
    fwrite(STDERR, "Seed did not preserve configured provider profile values\n");
    exit(1);
}
execute_sql(
    "UPDATE ai_assist_provider_profiles SET base_url = ?, model = ?, settings_json = ?, enabled = ?, is_default = ? WHERE provider_key = 'lm_studio_browser_local'",
    [
        $originalProvider['base_url'],
        $originalProvider['model'],
        $originalProvider['settings_json'],
        (int)$originalProvider['enabled'],
        (int)$originalProvider['is_default'],
    ]
);

$fields = FieldRegistry::definitions();
ai_assist_assert_same(count($fields), ai_assist_scalar('SELECT COUNT(*) FROM ai_assist_field_settings'), 'one field setting per registered field');

foreach (array_keys($fields) as $fieldKey) {
    $settingCount = ai_assist_scalar('SELECT COUNT(*) FROM ai_assist_field_settings WHERE field_key = ?', [$fieldKey]);
    ai_assist_assert_same(1, $settingCount, 'field setting exists for ' . $fieldKey);
    $defaultCount = ai_assist_scalar('SELECT COUNT(*) FROM ai_assist_prompt_field_links WHERE field_key = ? AND is_default = 1', [$fieldKey]);
    ai_assist_assert_same(1, $defaultCount, 'exactly one default prompt link for ' . $fieldKey);
}

$genericDefaultCount = ai_assist_scalar(
    'SELECT COUNT(*) FROM ai_assist_prompt_field_links pfl
     JOIN ai_assist_prompts p ON p.id = pfl.prompt_id
     WHERE pfl.is_default = 1 AND p.prompt_key = "universal_rewrite"'
);
ai_assist_assert_same(0, $genericDefaultCount, 'creative defaults do not point at the generic universal rewrite prompt');

$badDefaultRows = ai_assist_scalar(
    'SELECT COUNT(*) FROM ai_assist_prompts p
     LEFT JOIN ai_assist_prompt_versions v ON v.id = p.current_version_id
     WHERE p.status = "active" AND (p.current_version_id IS NULL OR v.status = "archived")'
);
ai_assist_assert_same(0, $badDefaultRows, 'active prompts have usable current versions');

$stamp = 'dbseed' . time() . random_int(100, 999);
execute_sql(
    "INSERT INTO characters (slug, name, core_identity, current_want, status) VALUES (?, ?, ?, ?, 'active')",
    [$stamp, 'Database Seed Character ' . $stamp, 'Identity ' . $stamp, 'Original want ' . $stamp]
);
$characterId = (int)db()->lastInsertId();
$seed->invoke(null);
$want = (string)(row('SELECT current_want FROM characters WHERE id = ?', [$characterId])['current_want'] ?? '');
if ($want !== 'Original want ' . $stamp) {
    fwrite(STDERR, "AI Assist schema/seed touched authoring data\n");
    exit(1);
}

pass('AI Assist database schema and seed lifecycle');
