<?php
declare(strict_types=1);

require_once __DIR__ . '/test_helpers.php';

$builder = read_repo_file('app/sister-site/prompt-builder.php');
$bootstrap = read_repo_file('app/sister-site/includes/bootstrap.php');
$layout = read_repo_file('app/sister-site/includes/layout.php');
$schema = read_repo_file('app/sql/schema.sql');
$repo = read_repo_file('app/src/Repository.php');
$js = read_repo_file('app/sister-site/assets/js/sister-site.js');
$css = read_repo_file('app/sister-site/assets/css/sister-site.css');

assert_contains($bootstrap, 'prompt-builder.php', 'Sister-site navigation links the prompt builder page');
assert_contains($builder, 'data-prompt-builder', 'Prompt builder page exposes the JS root hook');
assert_contains($builder, 'data-prompt-block-template', 'Prompt builder page includes a request block template');
assert_contains($builder, 'data-copy-generated-prompt', 'Prompt builder page includes copy prompt controls');
assert_contains($builder, 'data-preset-load-select', 'Prompt builder has visible preset load selects');
assert_contains($builder, '<option value="">Choose module</option>', 'Prompt builder creates truly blank request blocks');
assert_contains($builder, 'data-scene-field', 'Prompt builder has per-request scene selection');
assert_contains($builder, 'scene_lookup', 'Prompt builder can request scene facts directly');
assert_contains($builder, 'recipe_detail', 'Prompt builder can request one recipe directly');
assert_contains($builder, 'exchange_plan_recipes', 'Prompt builder can request exchange plan recipes directly');
assert_contains($builder, 'data-objective-field', 'Prompt builder can hide instructions until a module is selected');
assert_contains($layout, 'assets/js/sister-site.js', 'Prompt builder page receives sister-site JavaScript through the shared layout');
assert_not_contains($builder, 'assets/js/sister-site.js', 'Prompt builder page does not duplicate the shared sister-site JavaScript include');
assert_contains($builder, 'save_prompt_builder_preset', 'Prompt builder page can save presets');
assert_contains($builder, 'update_prompt_builder_preset', 'Prompt builder page can update presets');
assert_contains($builder, 'archive_prompt_builder_preset', 'Prompt builder page can archive presets');
assert_contains($builder, 'Repository::promptBuilderPresets', 'Prompt builder page loads presets through Repository');
assert_contains($builder, 'Repository::getAllScenes', 'Prompt builder page loads live scene dropdown data');
assert_contains($builder, 'Repository::sceneCharacters', 'Prompt builder page loads scene-attached character data');
assert_contains($builder, 'Repository::recipePreviews', 'Prompt builder page loads saved recipe previews');

assert_contains($schema, 'CREATE TABLE IF NOT EXISTS prompt_builder_presets', 'Schema creates prompt builder preset table');
assert_contains($repo, 'ensurePromptBuilderTables', 'Repository can ensure prompt builder tables');
assert_contains($repo, 'promptBuilderPresets', 'Repository can list prompt builder presets');
assert_contains($repo, 'savePromptBuilderPreset', 'Repository can save prompt builder presets');
assert_contains($repo, 'updatePromptBuilderPreset', 'Repository can update prompt builder presets');
assert_contains($repo, 'archivePromptBuilderPreset', 'Repository can archive prompt builder presets');

assert_contains($js, 'getRuntimeManifest', 'Generated prompt tells GPT v2 to load the manifest');
assert_contains($js, 'planRequest', 'Generated prompt tells GPT v2 to plan the request');
assert_contains($js, 'getContextPack', 'Generated prompt tells GPT v2 to fetch context packs');
assert_contains($js, 'executeOperation', 'Generated prompt tells GPT v2 to use executeOperation for live reads');
assert_contains($js, 'scene.lookup', 'Builder supports selected scene facts');
assert_contains($js, 'exchange.dialogue.current_scene', 'Builder supports all-exchange dialogue reference operation');
assert_contains($js, 'current_exchange_recipe', 'Exchange plan recipe prompt points GPT at exchange recipe fields');
assert_contains($js, 'exchange_recipes', 'Exchange plan recipe prompt points GPT at saved exchange recipes');
assert_contains($js, 'exchange.packet.get', 'Builder supports focused exchange packet operation');
assert_contains($js, 'character.voice.lookup', 'Builder supports selected character descriptions');
assert_contains($js, 'recipe.get', 'Builder supports selected recipe details');
assert_contains($js, 'recipe.previews.get', 'Builder supports saved recipe previews');
assert_contains($js, 'data-add-prompt-block', 'JS supports additive request blocks');
assert_contains($js, 'data-duplicate-this-block', 'JS supports duplicating individual request blocks');
assert_contains($js, 'data-move-block', 'JS supports moving request blocks');
assert_contains($js, "fields: ['scene']", 'JS shows scene selectors for scene-scoped modules');
assert_contains($js, "fields: ['scene_optional', 'characters']", 'JS supports optional scene scope for character lookup');
assert_contains($js, "fields: ['scene', 'exchange']", 'JS shows exchange selectors with the selected scene scope');
assert_contains($js, "fields: ['scene', 'characters']", 'JS shows character selectors where scene-scoped review needs them');
assert_contains($js, "fields: ['recipe']", 'JS only shows recipe selectors for recipe modules');
assert_contains($js, "fields: ['scene', 'preview']", 'JS shows saved previews for the selected scene scope');
assert_contains($js, 'selectedBlocks', 'Generated prompt ignores blank request blocks');
assert_contains($js, 'blockSceneId', 'Generated prompt uses per-request scenes instead of only the default scene');
assert_contains($js, 'Choose exchange', 'Focused exchange selector starts unselected');
assert_contains($js, 'Use your normal Custom GPT v2 runtime flow', 'Generated prompt starts with concise GPT v2 routing');
assert_not_contains($js, 'defaultObjective', 'Generated prompt does not auto-fill verbose module instructions');

assert_contains($css, '.prompt-builder-sticky', 'CSS includes mobile sticky prompt builder actions');
assert_contains($css, '.prompt-request-card', 'CSS styles compact request blocks');
assert_contains($css, '.prompt-builder-workspace', 'CSS styles prompt builder workspace');

assert_not_contains($js, 'Do not use old /api/*.php Actions', 'Generated prompt does not spend space warning about old Action routing');
assert_not_contains($builder . $js, 'get-current-writing-packet.php', 'Prompt builder does not route to legacy current packet endpoint');
assert_not_contains($builder . $js, 'get-writing-packet.php', 'Prompt builder does not route to legacy scene packet endpoint');
assert_not_contains($builder . $js, 'X-NBB-Action-Token', 'Prompt builder does not mention legacy Action token');
assert_not_contains($builder . $css, 'prompt-builder-sticky-preset', 'Preset loading is not placed in the sticky bar');

pass('sister-site GPT v2 prompt builder UI');
