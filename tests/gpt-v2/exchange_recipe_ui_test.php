<?php
declare(strict_types=1);

require_once __DIR__ . '/test_helpers.php';

$index = read_repo_file('app/index.php');
$js = read_repo_file('app/assets/js/app.js');
$repo = read_repo_file('app/src/Repository.php');

assert_contains($index, 'exchangeRecipeListMap', 'Scene page loads all saved exchange recipes per exchange');
assert_contains($index, '$exchangeRecipeCount', 'Scene page calculates exchange recipe counts');
assert_contains($index, 'data-exchange-recipe-form', 'Exchange recipe form exposes JS hook');
assert_contains($index, 'data-exchange-template-select', 'Exchange template dropdown exposes JS hook');
assert_contains($index, 'data-template-label', 'Template dropdown carries label data');
assert_contains($index, 'data-template-use-for', 'Template dropdown carries use-for data');
assert_contains($index, 'data-template-beats', 'Template dropdown carries beats data');
assert_contains($index, 'data-template-required-pivot', 'Template dropdown carries pivot data');
assert_contains($index, 'data-template-risk-notes', 'Template dropdown carries risk data');
assert_contains($index, 'data-recipe-field="label"', 'Recipe label field can be auto-filled');
assert_contains($index, 'data-recipe-field="beats"', 'Recipe beats field can be auto-filled');

assert_contains($js, 'data-exchange-recipe-form', 'JS initializes exchange recipe forms');
assert_contains($js, 'data-exchange-template-select', 'JS listens to template dropdown changes');
assert_contains($js, 'setRecipeField', 'JS can populate recipe fields');
assert_contains($js, 'templateBeats', 'JS applies template beats');
assert_contains($js, 'Template fields filled.', 'JS confirms template autofill');

assert_contains($repo, 'exchangeRecipeListMap', 'Repository supports all exchange recipe rows for UI counts');

pass('exchange recipe scene UI');
