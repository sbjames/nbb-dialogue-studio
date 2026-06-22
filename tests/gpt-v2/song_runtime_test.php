<?php

declare(strict_types=1);

$root = dirname(__DIR__, 2);

function song_runtime_read(string $path): string
{
    $contents = file_get_contents($path);
    if ($contents === false) {
        throw new RuntimeException('Could not read ' . $path);
    }
    return $contents;
}

function song_runtime_assert_contains(string $haystack, string $needle, string $label): void
{
    if (!str_contains($haystack, $needle)) {
        fwrite(STDERR, "Missing {$label}: {$needle}\n");
        exit(1);
    }
}

$repository = song_runtime_read($root . '/app/src/Repository.php');
$operations = song_runtime_read($root . '/app/src/AiRuntime/Operations/RepositoryOperation.php');
$database = song_runtime_read($root . '/app/src/AiRuntime/Database.php');
$planner = song_runtime_read($root . '/app/src/AiRuntime/PlannerService.php');
$schema = song_runtime_read($root . '/app/sql/schema.sql');
$openapi = song_runtime_read($root . '/custom-gpt-v2/openapi.actions.yaml');
$instructions = song_runtime_read($root . '/app/admin/ai-runtime/instructions.php');

foreach (['songs', 'song_scene_blocks', 'song_plans', 'song_versions', 'song_lines', 'song_line_keys', 'song_line_alternates', 'song_recipes', 'song_recipe_templates', 'song_audio_files'] as $table) {
    song_runtime_assert_contains($schema, 'CREATE TABLE IF NOT EXISTS ' . $table, 'schema table ' . $table);
    song_runtime_assert_contains($repository, $table, 'repository reference ' . $table);
}

foreach (['song.lookup', 'song.packet.get', 'song.scene_packet.get', 'song.setup.save', 'song.plan.save', 'song.lyrics.save', 'song.line_lock.save', 'song.line_alternate.save', 'song.version.set_current', 'song.scene.assign', 'song.block.move', 'song.recipe_templates.list', 'song.recipe_template.save', 'song.recipe.save', 'song.audio.list'] as $operation) {
    song_runtime_assert_contains($operations, "'{$operation}'", 'repository operation ' . $operation);
    song_runtime_assert_contains($database, "'{$operation}'", 'seeded operation ' . $operation);
    song_runtime_assert_contains($openapi, $operation, 'OpenAPI operation description ' . $operation);
}

foreach (['song.writing.context', 'song.rules.context', 'song.recipe.context', 'song.brainstorm.context', 'writing.song.core', 'policy.locked_song_lines', 'workflow.song_recipe_scope'] as $key) {
    song_runtime_assert_contains($database, $key, 'song runtime seed ' . $key);
}

foreach (['song.read', 'song.write', 'song.setup', 'song.plan', 'song.recipes', 'song.rules.read'] as $intent) {
    song_runtime_assert_contains($database, "'{$intent}'", 'song intent seed ' . $intent);
    song_runtime_assert_contains($planner, $intent, 'song planner route ' . $intent);
}

song_runtime_assert_contains($repository, 'LOCKED_SONG_LINE_CHANGED', 'locked line preservation error');
song_runtime_assert_contains($repository, 'audio_files', 'song packet audio metadata');
song_runtime_assert_contains($repository, 'song_recipe_templates', 'song lyric recipe scope');
song_runtime_assert_contains($openapi, 'mode:', 'OpenAPI read mode field');
foreach (['plan_title', 'brainstorm_notes', 'song_moment', 'section_map', 'rhyme_plan', 'chord_plan', 'motif_plan', 'character_turn', 'approval_status'] as $planField) {
    song_runtime_assert_contains($openapi, $planField, 'OpenAPI song plan field ' . $planField);
    song_runtime_assert_contains($database, "'{$planField}'", 'runtime song plan field ' . $planField);
    song_runtime_assert_contains($repository, "'{$planField}'", 'song packet plan field ' . $planField);
}
foreach (['dramatic_function', 'summary', 'hook', 'style_notes', 'key_signature', 'tempo', 'meter', 'chord_notes', 'motif_notes', 'per_song_instructions'] as $setupField) {
    song_runtime_assert_contains($openapi, $setupField, 'OpenAPI song setup field ' . $setupField);
    song_runtime_assert_contains($database, "'{$setupField}'", 'runtime song setup field ' . $setupField);
    song_runtime_assert_contains($repository, "'{$setupField}'", 'song packet setup field ' . $setupField);
}
song_runtime_assert_contains($instructions, "'song_writing'", 'admin song writing instruction target');
song_runtime_assert_contains($instructions, "'song_recipes'", 'admin song recipe instruction target');

fwrite(STDOUT, "song_runtime_test passed\n");
