<?php
declare(strict_types=1);

require_once __DIR__ . '/test_helpers.php';

$script = read_repo_file('app/sister-site/script.php');
$exchangeSetup = read_repo_file('app/sister-site/exchange-setup.php');
$recipePage = read_repo_file('app/sister-site/exchange_recipe.php');
$actions = read_repo_file('app/sister-site/includes/exchange-actions.php');
$bootstrap = read_repo_file('app/sister-site/includes/bootstrap.php');
$repo = read_repo_file('app/src/Repository.php');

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

assert_contains($exchangeSetup, 'open_recipe_builder', 'Sister exchange setup can continue into recipe creation');
assert_contains($exchangeSetup, 'sister_exchange_setup_recipe_redirect', 'Sister exchange setup redirects new exchanges to recipe builder');
assert_contains($exchangeSetup, 'exchange_recipe.php?scene_id=', 'Sister exchange setup links to the recipe builder page');

assert_contains($recipePage, 'save_sister_exchange_recipe', 'Sister exchange recipe page exposes a create recipe POST action');
assert_contains($recipePage, 'Repository::saveExchangeRecipe', 'Sister exchange recipe page creates recipes through Repository');
assert_contains($recipePage, 'data-exchange-recipe-form', 'Sister exchange recipe page supports template autofill');
assert_contains($recipePage, 'data-exchange-template-select', 'Sister exchange recipe page has a template picker');
assert_contains($recipePage, 'make_current', 'Sister exchange recipe page lets new recipes become current');
assert_contains($recipePage, 'exchangeRecipeListMap', 'Sister exchange recipe page shows saved recipe history');
assert_contains($recipePage, 'set_sister_exchange_recipe_current', 'Sister exchange recipe page can promote existing recipes');

assert_contains($bootstrap, 'exchange_recipe.php', 'Sister exchange recipe page is available in sister-site navigation');

assert_contains($actions, 'sister_exchange_set_current_recipe', 'Sister exchange actions include a set-current recipe helper');
assert_contains($actions, 'setCurrentExchangeRecipe', 'Sister exchange action helper delegates to Repository');
assert_contains($actions, 'sister_exchange_delete', 'Sister exchange actions include a delete helper');
assert_contains($actions, 'DELETE FROM scene_exchanges WHERE id = ?', 'Sister exchange delete removes the selected exchange');

assert_contains($repo, 'setCurrentExchangeRecipe', 'Repository supports promoting an existing exchange recipe');
assert_contains($repo, 'updateExchangeRecipe', 'Repository supports updating an existing exchange recipe');
assert_contains($repo, 'UPDATE scene_exchange_recipes SET is_current = 0 WHERE exchange_id = ?', 'Repository clears current recipes before promotion');
assert_contains($repo, 'UPDATE scene_exchange_recipes SET is_current = 1 WHERE id = ? AND exchange_id = ?', 'Repository promotes the selected existing recipe');

pass('sister exchange recipe UI');
