<?php
declare(strict_types=1);

require_once __DIR__ . '/test_helpers.php';

$script = read_repo_file('app/sister-site/script.php');
$sceneSetup = read_repo_file('app/sister-site/scene-setup.php');
$exchangeSetup = read_repo_file('app/sister-site/exchange-setup.php');
$recipePage = read_repo_file('app/sister-site/exchange-recipe-editor.php');
$legacyRecipePage = read_repo_file('app/sister-site/exchange_recipe.php');
$actions = read_repo_file('app/sister-site/includes/exchange-actions.php');
$bootstrap = read_repo_file('app/sister-site/includes/bootstrap.php');
$repo = read_repo_file('app/src/Repository.php');
$js = read_repo_file('app/sister-site/assets/js/sister-site.js');
$dgenPage = read_repo_file('app/sister-site/dialogue-generator.php');
$dgenJs = read_repo_file('app/sister-site/assets/js/dialogue-generator.js');
$dgenApi = read_repo_file('app/sister-site/dialogue-generator-api.php');
$dgenDraftApi = read_repo_file('app/sister-site/dialogue-generator-drafts-api.php');
$dgenLib = read_repo_file('app/sister-site/includes/dialogue-generator-lib.php');

assert_contains($script, 'exchangeRecipeListMap', 'Sister script page loads all saved exchange recipes per exchange');
assert_contains($script, '$exchangeRecipeListMap[$exchangeId]', 'Sister script page reads recipes for each exchange card');
assert_contains($script, 'set_sister_exchange_recipe_current', 'Sister script page exposes set-current recipe POST action');
assert_contains($script, 'recipe_id', 'Sister script set-current form posts a recipe id');
assert_contains($script, 'Parent scene recipe:', 'Sister script plan header shows parent scene recipe');
assert_contains($script, 'create_sister_scene_exchange_plan', 'Sister script can create a first exchange plan for scenes without one');
assert_contains($script, 'Create plan and exchange', 'Sister script no-plan state offers first exchange creation');
assert_contains($script, 'Repository::saveSceneExchangePlan', 'Sister script creates the first exchange through Repository');
assert_contains($script, 'Exchange recipes (', 'Sister script renders exchange recipe details');
assert_contains($script, 'Set as current', 'Sister script lets a non-current recipe be promoted');
assert_contains($script, 'exchange_recipe.php?scene_id=', 'Sister script links each exchange to the recipe builder page');
assert_contains($script, 'update_sister_exchange_recipe', 'Sister script exposes an edit recipe POST action');
assert_contains($script, 'Edit recipe', 'Sister script renders edit controls for existing exchange recipes');
assert_contains($script, 'Save recipe changes', 'Sister script can save edits to existing exchange recipes');
assert_contains($script, 'delete_sister_exchange', 'Sister script exposes a delete exchange POST action');
assert_contains($script, 'exchange-delete-panel', 'Sister script renders delete controls inside expanded exchange panels');
assert_contains($script, 'confirm_delete_exchange_id', 'Sister script uses a two-step exchange delete confirmation');
assert_contains($script, 'Confirm delete?', 'Sister script renders visible delete confirmation copy');

assert_contains($sceneSetup, '<details class="scene-setup-section" open>' . PHP_EOL . '        <summary>Witnesses & objects</summary>', 'Sister scene setup keeps witness/object fields visible by default');

assert_contains($exchangeSetup, 'open_recipe_builder', 'Sister exchange setup can continue into recipe creation');
assert_contains($exchangeSetup, 'sister_exchange_setup_recipe_redirect', 'Sister exchange setup redirects new exchanges to recipe builder');
assert_contains($exchangeSetup, 'exchange_recipe.php?scene_id=', 'Sister exchange setup links to the recipe builder page');

assert_contains($recipePage, 'save_sister_exchange_recipe', 'Exchange recipe editor exposes a create recipe POST action');
assert_contains($recipePage, 'update_sister_exchange_recipe', 'Exchange recipe editor can update saved recipes');
assert_contains($recipePage, 'duplicate_sister_exchange_recipe', 'Exchange recipe editor can duplicate saved recipes');
assert_contains($recipePage, 'delete_sister_exchange_recipe', 'Exchange recipe editor can delete saved recipes');
assert_contains($recipePage, 'save_sister_exchange_recipe_template', 'Exchange recipe editor can save templates');
assert_contains($recipePage, 'duplicate_sister_exchange_recipe_template', 'Exchange recipe editor can duplicate templates');
assert_contains($recipePage, 'delete_sister_exchange_recipe_template', 'Exchange recipe editor can delete templates');
assert_contains($recipePage, 'data-exchange-recipe-form', 'Exchange recipe editor supports sister-site AI tools on recipe forms');
assert_contains($recipePage, 'data-exchange-template-select', 'Exchange recipe editor has a template picker');
assert_contains($recipePage, 'search_scope', 'Exchange recipe editor exposes scoped search');
assert_contains($recipePage, 'prefill_template_id', 'Exchange recipe editor can prefill a recipe from a template');
assert_contains($recipePage, 'prefill_beats', 'Exchange recipe editor can receive prefilled recipe beats from other pages');
assert_contains($recipePage, 'All scenes', 'Exchange recipe editor is not tied to a scene by default');
assert_contains($recipePage, 'Repository::searchExchangeRecipes', 'Exchange recipe editor uses repository search helpers');
assert_contains($recipePage, 'Repository::searchExchangeRecipeTemplates', 'Exchange recipe editor searches templates through Repository');

assert_contains($legacyRecipePage, 'exchange-recipe-editor.php', 'Legacy exchange recipe route redirects to the new editor');

assert_contains($bootstrap, 'exchange-recipe-editor.php', 'Exchange recipe editor is available in sister-site navigation');

assert_contains($actions, 'sister_exchange_set_current_recipe', 'Sister exchange actions include a set-current recipe helper');
assert_contains($actions, 'setCurrentExchangeRecipe', 'Sister exchange action helper delegates to Repository');
assert_contains($actions, 'sister_exchange_delete', 'Sister exchange actions include a delete helper');
assert_contains($actions, 'DELETE FROM scene_exchanges WHERE id = ?', 'Sister exchange delete removes the selected exchange');

assert_contains($repo, 'setCurrentExchangeRecipe', 'Repository supports promoting an existing exchange recipe');
assert_contains($repo, 'updateExchangeRecipe', 'Repository supports updating an existing exchange recipe');
assert_contains($repo, 'searchExchangeRecipes', 'Repository supports saved exchange recipe search');
assert_contains($repo, 'searchExchangeRecipeTemplates', 'Repository supports exchange recipe template search');
assert_contains($repo, 'duplicateExchangeRecipe', 'Repository supports duplicating saved exchange recipes');
assert_contains($repo, 'deleteExchangeRecipe', 'Repository supports deleting saved exchange recipes');
assert_contains($repo, 'duplicateExchangeRecipeTemplate', 'Repository supports duplicating exchange recipe templates');
assert_contains($repo, 'deleteExchangeRecipeTemplate', 'Repository supports deleting exchange recipe templates');
assert_contains($repo, 'UPDATE scene_exchange_recipes SET is_current = 0 WHERE exchange_id = ?', 'Repository clears current recipes before promotion');
assert_contains($repo, 'UPDATE scene_exchange_recipes SET is_current = 1 WHERE id = ? AND exchange_id = ?', 'Repository promotes the selected existing recipe');

assert_contains($js, 'setupExchangeRecipeForms', 'Sister-site JS initializes exchange recipe forms');
assert_contains($js, 'data-exchange-template-select', 'Sister-site JS listens to exchange template selections');
assert_contains($js, 'Template fields filled.', 'Sister-site JS confirms template autofill');

assert_contains($dgenPage, 'data-dgen-edit-recipes', 'Dialogue generator has an exchange recipe editor handoff link');
assert_contains($dgenPage, 'data-dgen-object', 'Dialogue generator captures an object/secret/evidence field');
assert_contains($dgenPage, 'data-dgen-ai-adapt', 'Dialogue generator routes beat adaptation through AI Assist');
assert_contains($dgenPage, 'data-dgen-ai-stack', 'Dialogue generator routes stack generation through AI Assist');
assert_contains($dgenJs, 'object_context', 'Dialogue generator persists object context in the draft');
assert_contains($dgenJs, 'exchange_draft.generalize', 'Dialogue generator generalizes successful drafts through AI Assist');
assert_contains($dgenJs, "api('save_generalized_recipe'", 'Dialogue generator saves reviewed generalized templates');
assert_contains($dgenDraftApi, 'saveGeneralizedRecipe', 'Persistent draft endpoint saves reusable exchange templates');
assert_contains($dgenApi, 'OBJECT_CONTEXT', 'Dialogue generator API exposes object context to prompt variables');
assert_contains($dgenApi, 'DEFINED OBJECT / SECRET / EVIDENCE', 'Dialogue generator API forces object replacement guidance into prompts');
assert_contains($dgenApi, 'Repository::saveExchangeRecipeTemplate', 'Dialogue generator saves plans as exchange recipe templates');
assert_contains($dgenApi, 'dgen_line_regeneration_error', 'Dialogue generator rejects duplicate or unchanged regenerated lines before saving');
assert_contains($dgenApi, "'line_regenerated'", 'Dialogue generator keeps line regeneration drafts out of scene reload results until accepted');
assert_contains($dgenLib, '{{OBJECT_CONTEXT}}', 'Default dialogue generator templates include object context');

pass('sister exchange recipe UI');
