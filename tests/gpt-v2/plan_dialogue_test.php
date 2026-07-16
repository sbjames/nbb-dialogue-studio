<?php
declare(strict_types=1);

require_once __DIR__ . '/test_helpers.php';

$planner = read_repo_file('app/src/AiRuntime/PlannerService.php');
$database = read_repo_file('app/src/AiRuntime/Database.php');

assert_contains($planner, "dialogue.generate", 'Planner routes dialogue generation');
assert_contains($planner, "dialogue.rules.read", 'Planner routes dialogue writing-rules requests');
assert_contains($planner, "scene_id", 'Planner extracts scene selectors');
assert_contains($planner, "MISSING_SELECTOR", 'Planner blocks missing scene selectors instead of fetching broad data');
assert_contains($planner, "No scene selector is required for this rules-only request.", 'Planner does not require a scene for writing-rules requests');
assert_contains($planner, "dialogue|dialog|scene|exchange", 'Planner treats dialog spelling as dialogue for selector fallback');
assert_contains($planner, "isMetaToolQuestion", 'Planner detects meta/tool questions that should not require scene selectors');
assert_contains($planner, "Do not require a scene selector for workflow, packet, instruction, or capability questions.", 'Planner explains story meta questions without asking for a scene');
assert_contains($planner, "context.notes.manage", 'Planner routes living-bible and context-note questions');
assert_contains($planner, "living bible|context notes?", 'Planner recognizes living-bible and context-note language');
assert_contains($planner, "context.text_blob.save", 'Planner points living-bible note writes at text blobs');

assert_contains($database, "dialogue.generate", 'Runtime seed includes dialogue.generate intent');
assert_contains($database, "dialogue.rules.read", 'Runtime seed includes dialogue.rules.read intent');
assert_contains($database, "dialogue.rules.context", 'Runtime seed includes no-scene dialogue rules context');
assert_contains($database, "writing.dialogue.core", 'Runtime seed includes dialogue writing instructions');
assert_contains($database, "writing.adult_farce.boundaries", 'Runtime seed includes previous GPT adult-farce boundaries');
assert_contains($database, "writing.character.defaults", 'Runtime seed includes previous GPT character defaults');
assert_contains($database, "workflow.punch_up", 'Runtime seed includes previous GPT punch-up workflow');
assert_contains($database, "format.script.dialogue", 'Runtime seed includes dialogue formatting instructions');
assert_contains($database, "dialogue.save", 'Runtime seed includes dialogue.save operation');
assert_contains($database, "policy.save_confirmation", 'Runtime seed includes save confirmation policy');
assert_contains($database, "context.notes.manage", 'Runtime seed includes context/living-bible note intent');
assert_contains($database, "ramble captures, draft plans", 'Operation map describes ramble and draft-plan text blobs');
assert_contains($database, "exchange.recipes", 'Runtime seed includes exchange.recipes intent');
assert_contains($database, "format.exchange_recipes", 'Runtime seed includes exchange recipe formatting instructions');
assert_contains($planner, "exchange.recipes", 'Planner routes exchange recipe prompts');
assert_contains($planner, "save|store|update|correct|revise", 'Planner prioritizes approved exchange recipe saves over focused dialogue writing');
assert_contains($planner, "isExchangeDialogueSave", 'Planner keeps exchange dialogue saves out of the scene dialogue operation');
assert_contains($planner, "exchange\\.dialogue\\.save", 'Planner prioritizes the focused exchange dialogue save operation');
assert_contains($planner, "create|add|start|make", 'Planner recognizes explicit new-scene requests');
assert_contains($planner, "scene.upsert only after explicit user approval", 'Planner routes approved new scenes to scene.upsert');
assert_contains($planner, "unset(\$selectors['scene_id'])", 'New-scene ordinals are not mistaken for existing database scene ids');
assert_contains($database, "'scene.upsert']", 'Scene planning intent allows the additive scene.upsert operation');

pass('gpt-v2 dialogue planner contract');
